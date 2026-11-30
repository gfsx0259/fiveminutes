<?php

declare(strict_types=1);

namespace App\Context\Postback;

use Beeterty\ClickHouse\Client;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use JsonException;

final readonly class PostbackDeliveryRepository
{
    private const string SELECT_COLUMNS = 'id, attempt, postback_id, organization_id, lead_uuid, event, is_test, status,
                    method, url, headers, body, response_code, response_body, error, duration_ms, next_attempt_at, created_at';

    public function __construct(private Client $clickhouse) {}

    public function add(PostbackDelivery $delivery): void
    {
        $this->clickhouse->insert('postback_deliveries', [[
            'id' => $delivery->id,
            'attempt' => $delivery->attempt,
            'postback_id' => $delivery->postbackId,
            'organization_id' => $delivery->organizationId,
            'lead_uuid' => $delivery->leadUuid,
            'event' => $delivery->event,
            'is_test' => $delivery->isTest ? 1 : 0,
            'status' => $delivery->status,
            'method' => $delivery->method,
            'url' => $delivery->url,
            'headers' => json_encode($delivery->headers, JSON_UNESCAPED_UNICODE) ?: '{}',
            'body' => $delivery->body,
            'response_code' => $delivery->responseCode,
            'response_body' => $delivery->responseBody,
            'error' => $delivery->error,
            'duration_ms' => $delivery->durationMs,
            'next_attempt_at' => $delivery->nextAttemptAt === null ? null : $this->format($delivery->nextAttemptAt),
            'created_at' => $this->format($delivery->createdAt),
        ]]);
    }

    /**
     * The newest try of every delivery of the postbacks, newest delivery first, at most `perPostback` for each postback.
     *
     * @param list<string> $postbackIds
     * @return Collection<int, PostbackDelivery>
     */
    public function latest(array $postbackIds, int $perPostback): Collection
    {
        if ($postbackIds === []) {
            return new ArrayCollection();
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM (
                 SELECT ' . self::SELECT_COLUMNS . '
                 FROM postback_deliveries
                 WHERE has(:postback_ids, toString(postback_id)) AND created_at >= now() - INTERVAL 7 DAY
                 ORDER BY attempt DESC
                 LIMIT 1 BY id
             )
             ORDER BY created_at DESC
             LIMIT ' . $perPostback . ' BY postback_id',
            ['postback_ids' => $postbackIds],
        )->rows();

        return new ArrayCollection(array_map($this->delivery(...), $rows));
    }

    /**
     * Deliveries that ended during the last day: one terminal row per delivery.
     *
     * @param list<string> $postbackIds
     * @return Collection<int, PostbackTally>
     */
    public function tally(array $postbackIds): Collection
    {
        if ($postbackIds === []) {
            return new ArrayCollection();
        }
        $rows = $this->clickhouse->query(
            "SELECT toString(postback_id) AS postback_id,
                    countIf(status = 'sent') AS sent,
                    countIf(status = 'failed') AS failed
             FROM postback_deliveries
             WHERE has(:postback_ids, toString(postback_id)) AND created_at >= now() - INTERVAL 1 DAY
             GROUP BY postback_id",
            ['postback_ids' => $postbackIds],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): PostbackTally => new PostbackTally((string) $row['postback_id'], (int) $row['sent'], (int) $row['failed']),
            $rows,
        ));
    }

    public function findById(string $id): ?PostbackDelivery
    {
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM postback_deliveries
             WHERE id = :id
             ORDER BY attempt DESC
             LIMIT 1',
            ['id' => $id],
        )->rows();

        return $rows === [] ? null : $this->delivery($rows[0]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function delivery(array $row): PostbackDelivery
    {
        try {
            $decoded = json_decode((string) $row['headers'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = [];
        }
        $headers = [];
        foreach (is_array($decoded) ? $decoded : [] as $name => $value) {
            $headers[(string) $name] = is_scalar($value) ? (string) $value : '';
        }

        return new PostbackDelivery(
            (string) $row['id'],
            (int) $row['attempt'],
            (string) $row['postback_id'],
            (string) $row['organization_id'],
            $row['lead_uuid'] === null ? null : (string) $row['lead_uuid'],
            (string) $row['event'],
            (int) $row['is_test'] === 1,
            (string) $row['status'],
            (string) $row['method'],
            (string) $row['url'],
            $headers,
            (string) $row['body'],
            $row['response_code'] === null ? null : (int) $row['response_code'],
            (string) $row['response_body'],
            (string) $row['error'],
            (int) $row['duration_ms'],
            $row['next_attempt_at'] === null ? null : $this->time((string) $row['next_attempt_at']),
            $this->time((string) $row['created_at']),
        );
    }

    private function time(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value, new DateTimeZone('UTC'));
    }

    private function format(DateTimeInterface $at): string
    {
        return DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
    }
}
