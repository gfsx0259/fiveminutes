<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Lead\LeadConversionDesk;
use App\Context\Postback\PostbackProbe;
use App\Context\Postback\PostbackRequest;
use App\Context\Postback\PostbackSender;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;
use Throwable;

/**
 * Asks the CRM of a connection which of the leads it received have deposited, and approves them: a deposit is the
 * conversion of a CPA lead, exactly as if the partner pressed Approve.
 *
 * The poll sees only leads this connection pushed (the push journal knows them), so a CRM shared with other sources is safe.
 */
final readonly class CrmPuller
{
    private const int MAX_PAGES = 100;
    private const int HISTORY_DAYS = 60;

    public function __construct(
        private CrmAdapterRepository $adapters,
        private CrmConnectionKit $kit,
        private CrmRequestBuilder $requests,
        private PostbackSender $sender,
        private CrmDeliveryRepository $deliveries,
        private CrmJournal $journal,
        private LeadConversionDesk $conversions,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * Whether the connection is polled at all: CPL is paid on delivery, so there is nothing to wait for.
     */
    public function polls(CrmConnection $connection, CrmAdapter $adapter): bool
    {
        return $adapter->getPullSchema() !== null
            && in_array($connection->getScope(), [CrmConnection::SCOPE_ALL, CrmConnection::SCOPE_CPA], true);
    }

    /**
     * @param bool $manual The partner asked for it: the run is journaled even when there was nothing to ask
     */
    public function run(CrmConnection $connection, bool $manual): CrmPullResult
    {
        $adapter = $this->adapters->findById($connection->getAdapterId());
        $schema = $adapter?->getPullSchema();
        if ($adapter === null || $schema === null || !$this->polls($connection, $adapter)) {
            return new CrmPullResult(0, 0, 0, 0, '', 'This connection is not checked for deposits');
        }

        $now = $this->clock->now();
        $pushed = $this->deliveries->pushed($connection->getId(), $now->modify('-' . self::HISTORY_DAYS . ' days'));
        if ($pushed === []) {
            $result = new CrmPullResult(0, 0, 0, 0, '', 'No pushed leads to check yet');
            if ($manual) {
                $this->record($connection, $adapter, new PostbackRequest('', '', [], ''), null, $result);
            }

            return $result;
        }

        $secrets = $this->kit->secrets($adapter, $connection);
        $progress = new CrmPullProgress();
        $deposits = [];
        try {
            $rules = $this->rules($schema);
            $this->fetch($connection, $adapter, $schema, $now, $progress, function (array $row, string $id) use ($rules, &$deposits): void {
                foreach ($rules as $rule) {
                    if (CrmPath::holds($row, $rule)) {
                        $deposits[$id] = true;
                        break;
                    }
                }
            });
            $override = $schema['deposit']['request'] ?? null;
            if (is_array($override) && $override !== []) {
                $this->fetch($connection, $adapter, $this->overridden($schema, $override), $now, $progress, function (array $row, string $id) use (&$deposits): void {
                    $deposits[$id] = true;
                });
            }
        } catch (CrmPullFailure $failure) {
            $result = new CrmPullResult($progress->requests, $progress->rows, 0, 0, $failure->getMessage());
            $this->record($connection, $adapter, $progress->first, $progress->last, $result);

            return $result;
        } catch (InvalidArgumentException $exception) {
            $result = new CrmPullResult($progress->requests, $progress->rows, 0, 0, $exception->getMessage());
            $this->record($connection, $adapter, $progress->first ?? new PostbackRequest('', '', [], ''), $progress->last, $result);

            return $result;
        }

        $matched = $this->matched(array_keys($deposits), (string) ($schema['match'] ?? 'external_id'), $pushed);
        $approved = 0;
        $error = '';
        foreach ($matched as $externalId => $leadUuid) {
            try {
                $lead = $this->conversions->approveFromCrm($leadUuid);
            } catch (Throwable $exception) {
                $error = 'Lead ' . $leadUuid . ' was not approved: ' . $exception->getMessage();
                continue;
            }
            if ($lead === null) {
                continue;
            }
            ++$approved;
            $this->journal->record(
                $this->uuids->uuid4()->toString(),
                1,
                $connection,
                $leadUuid,
                CrmDelivery::DEPOSIT,
                false,
                CrmDelivery::SENT,
                new PostbackRequest('', '', [], ''),
                null,
                'Deposit reported by the CRM, lead approved',
                '',
                new CrmAnswer(true, (string) $externalId, null, ''),
                0,
                null,
                $secrets,
            );
        }
        $result = new CrmPullResult($progress->requests, $progress->rows, count($matched), $approved, $error);
        $this->record($connection, $adapter, $progress->first ?? new PostbackRequest('', '', [], ''), $progress->last, $result);

        return $result;
    }

    /**
     * Requests the pages of one poll and hands every row with its id to `$each`.
     *
     * @param array<string, mixed> $schema
     * @param callable(array<mixed, mixed>, string): void $each
     */
    private function fetch(CrmConnection $connection, CrmAdapter $adapter, array $schema, DateTimeImmutable $now, CrmPullProgress $fetched, callable $each): void
    {
        $paging = is_array($schema['paging'] ?? null) ? $schema['paging'] : [];
        $page = is_array($paging['page'] ?? null) ? $paging['page'] : null;
        $cursor = is_array($paging['cursor'] ?? null) ? $paging['cursor'] : null;
        $schema = $page === null ? $schema : $this->withPageParam($schema, $page);
        $format = (string) ($schema['date_format'] ?? 'Y-m-d');
        $from = $now->modify('-' . max(1, min(60, (int) ($schema['window_days'] ?? 7))) . ' days');
        $fromText = $this->date($from, $format);
        $toText = $this->date($now, $format);
        $idPath = (string) ($schema['id'] ?? 'id');
        $rowsPath = (string) ($schema['rows'] ?? '');
        $start = (int) ($page['start'] ?? 0);
        $step = max(1, (int) ($page['step'] ?? 1));
        $seen = [];

        for ($n = 0; $n < self::MAX_PAGES; ++$n) {
            $poll = ['from' => $fromText, 'to' => $toText, 'page' => (string) ($start + $n * $step)];
            $context = $this->kit->context($adapter, $connection, [], $poll);
            $request = $this->requests->build($schema, $context);
            $probe = $this->sender->probe($request);
            ++$fetched->requests;
            $fetched->first ??= $request;
            $fetched->last = $probe;
            if (!$probe->succeeded()) {
                throw new CrmPullFailure($probe->error !== '' ? $probe->error : 'HTTP ' . $probe->code);
            }
            $tree = json_decode($probe->body, true);
            if (!is_array($tree)) {
                throw new CrmPullFailure('The CRM answer is not JSON');
            }
            $rows = CrmPath::read($tree, $rowsPath);
            $rows = is_array($rows) ? array_values(array_filter($rows, is_array(...))) : [];

            $fresh = 0;
            foreach ($rows as $row) {
                $id = CrmPath::text($row, $idPath);
                if ($id === null || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                ++$fresh;
                ++$fetched->rows;
                $each($row, $id);
            }

            if ($cursor !== null) {
                $token = CrmPath::text($tree, (string) ($cursor['from_response'] ?? ''));
                if ($rows === [] || $token === null) {
                    return;
                }
                $value = is_numeric($token) && strlen($token) >= 9 ? date((string) ($cursor['format'] ?? $format), (int) $token) : $token;
                if (($cursor['apply_to'] ?? 'from') === 'to') {
                    if ($value === $toText) {
                        return;
                    }
                    $toText = $value;
                } else {
                    if ($value === $fromText) {
                        return;
                    }
                    $fromText = $value;
                }
                continue;
            }
            // Without paging there is one request. With paging, an empty page or a page of rows already seen is the end:
            // some CRMs ignore a page they do not have and answer the last one again.
            if ($page === null || $rows === [] || $fresh === 0) {
                return;
            }
        }
    }

    /**
     * The page number goes where the adapter says, unless the schema already places `{{poll.page}}` itself.
     *
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $page
     * @return array<string, mixed>
     */
    private function withPageParam(array $schema, array $page): array
    {
        if (str_contains((string) json_encode($schema), 'poll.page')) {
            return $schema;
        }
        $param = (string) ($page['param'] ?? '');
        if ($param === '') {
            return $schema;
        }
        if (($page['in'] ?? 'query') === 'body') {
            $body = is_array($schema['body'] ?? null) ? $schema['body'] : [];
            $body[$param] = '{{poll.page}}';
            $schema['body'] = $body;
        } else {
            $url = (string) ($schema['url'] ?? '');
            $schema['url'] = $url . (str_contains($url, '?') ? '&' : '?') . rawurlencode($param) . '={{poll.page}}';
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function overridden(array $schema, array $override): array
    {
        foreach (['method', 'url', 'encoding', 'headers', 'body', 'rows', 'id', 'paging'] as $key) {
            if (array_key_exists($key, $override)) {
                $schema[$key] = $override[$key];
            }
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $schema
     * @return list<array<string, mixed>>
     */
    private function rules(array $schema): array
    {
        $rules = $schema['deposit']['rules'] ?? [];

        return is_array($rules) ? array_values(array_filter($rules, is_array(...))) : [];
    }

    /**
     * @param list<int|string> $ids
     * @param list<array{leadUuid: string, externalId: string}> $pushed
     * @return array<string, string> Id in the CRM => lead uuid
     */
    private function matched(array $ids, string $match, array $pushed): array
    {
        $known = [];
        foreach ($pushed as $push) {
            $key = $match === 'lead_id' ? strtolower($push['leadUuid']) : $push['externalId'];
            if ($key !== '') {
                $known[$key] = $push['leadUuid'];
            }
        }
        $found = [];
        foreach ($ids as $id) {
            $id = (string) $id;
            $key = $match === 'lead_id' ? strtolower($id) : $id;
            if (isset($known[$key])) {
                $found[$id] = $known[$key];
            }
        }

        return $found;
    }

    private function date(DateTimeInterface $at, string $format): string
    {
        return $format === 'unix' ? (string) $at->getTimestamp() : $at->format($format);
    }

    private function record(CrmConnection $connection, CrmAdapter $adapter, ?PostbackRequest $request, ?PostbackProbe $probe, CrmPullResult $result): void
    {
        $this->journal->record(
            $this->uuids->uuid4()->toString(),
            1,
            $connection,
            null,
            CrmDelivery::PULL,
            false,
            $result->error === '' ? CrmDelivery::SENT : CrmDelivery::FAILED,
            $request ?? new PostbackRequest('', '', [], ''),
            $probe?->code,
            $result->summary(),
            $result->error,
            null,
            $probe?->durationMs ?? 0,
            null,
            $this->kit->secrets($adapter, $connection),
        );
    }
}
