<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Lead\LeadBulkSelection;
use App\Context\Lead\LeadListQuery;
use App\Context\Lead\LeadSearchClause;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

/**
 * Bulk lead selection: either an explicit uuid list (page pick) or matchAll + the same
 * journal filters as GET /leads so the server resolves ids (Gmail-style "all matching").
 */
#[FromBody]
final class LeadBulkSelectionForm extends AbstractInput
{
    public function __construct(
        /** @var list<mixed> */
        public readonly array $uuids = [],
        public readonly bool $matchAll = false,
        public readonly int $from = 0,
        public readonly int $to = 0,
        public readonly string $review = '',
        public readonly string $lead = '',
        public readonly string $order = '',
        public readonly string $verticals = '',
        public readonly string $countries = '',
        public readonly string $traffics = '',
        public readonly string $statuses = '',
        public readonly string $phone = '',
        public readonly string $name = '',
        public readonly string $email = '',
        public readonly string $clientStatus = '',
        public readonly string $deposit = '',
        public readonly string $partner = '',
        public readonly string $affiliate = '',
        /** JSON list of {field, op|operator, value} for the universal search row. */
        public readonly string $search = '',
    ) {}

    public function selection(): LeadBulkSelection
    {
        if ($this->matchAll) {
            return new LeadBulkSelection(
                filters: $this->query(),
                partnerEmail: trim($this->partner),
                affiliateEmail: trim($this->affiliate),
            );
        }

        return new LeadBulkSelection(uuids: $this->parsedUuids());
    }

    /**
     * @return list<string>
     */
    private function parsedUuids(): array
    {
        $out = [];
        foreach ($this->uuids as $uuid) {
            if (!is_string($uuid)) {
                continue;
            }
            $uuid = strtolower(trim($uuid));
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $uuid) !== 1) {
                continue;
            }
            $out[$uuid] = $uuid;
        }
        $list = array_values($out);
        if ($list === []) {
            throw new InvalidArgumentException('uuids must contain at least one lead id');
        }
        if (count($list) > LeadBulkSelection::MAX) {
            throw new InvalidArgumentException('uuids must contain at most ' . LeadBulkSelection::MAX . ' lead ids');
        }

        return $list;
    }

    private function query(): LeadListQuery
    {
        return new LeadListQuery(
            offset: 0,
            limit: LeadBulkSelection::MAX,
            from: $this->moment($this->from),
            to: $this->moment($this->to),
            review: $this->review === '1' || $this->review === 'true',
            leadId: $this->lead,
            orderId: $this->order,
            verticals: $this->list($this->verticals),
            countries: array_map(strtoupper(...), $this->list($this->countries)),
            traffics: $this->list($this->traffics),
            statuses: $this->list($this->statuses),
            phone: $this->phone,
            name: $this->name,
            email: $this->email,
            clientStatus: $this->clientStatus,
            deposit: $this->deposit === '' ? null : ($this->deposit === 'yes' || $this->deposit === '1' || $this->deposit === 'true'),
            search: $this->searchClauses(),
        );
    }

    /**
     * @return list<LeadSearchClause>
     */
    private function searchClauses(): array
    {
        $raw = trim($this->search);
        if ($raw === '') {
            return [];
        }
        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return LeadSearchClause::listFrom($decoded);
    }

    private function moment(int $milliseconds): ?DateTimeImmutable
    {
        if ($milliseconds <= 0) {
            return null;
        }

        return (new DateTimeImmutable('@' . intdiv($milliseconds, 1000)))
            ->modify('+' . ($milliseconds % 1000) . ' milliseconds')
            ->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * @return list<string>
     */
    private function list(string $value): array
    {
        return array_values(array_unique(array_filter(explode(',', $value), static fn (string $item): bool => $item !== '')));
    }
}
