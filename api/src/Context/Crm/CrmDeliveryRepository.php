<?php

declare(strict_types=1);

namespace App\Context\Crm;

use Beeterty\ClickHouse\Client;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use JsonException;

final readonly class CrmDeliveryRepository
{
    private const string SELECT_COLUMNS = 'id, attempt, connection_id, organization_id, lead_uuid, kind, is_test, status,
                    method, url, headers, body, response_code, response_body, error, external_id, autologin,
                    duration_ms, next_attempt_at, created_at';

    public function __construct(private Client $clickhouse) {}

    public function add(CrmDelivery $delivery): void
    {
        $this->clickhouse->insert('crm_deliveries', [[
            'id' => $delivery->id,
            'attempt' => $delivery->attempt,
            'connection_id' => $delivery->connectionId,
            'organization_id' => $delivery->organizationId,
            'lead_uuid' => $delivery->leadUuid,
            'kind' => $delivery->kind,
            'is_test' => $delivery->isTest ? 1 : 0,
            'status' => $delivery->status,
            'method' => $delivery->method,
            'url' => $delivery->url,
            'headers' => json_encode($delivery->headers, JSON_UNESCAPED_UNICODE) ?: '{}',
            'body' => $delivery->body,
            'response_code' => $delivery->responseCode,
            'response_body' => $delivery->responseBody,
            'error' => $delivery->error,
            'external_id' => $delivery->externalId,
            'autologin' => $delivery->autologin,
            'duration_ms' => $delivery->durationMs,
            'next_attempt_at' => $delivery->nextAttemptAt === null ? null : $this->format($delivery->nextAttemptAt),
            'created_at' => $this->format($delivery->createdAt),
        ]]);
    }

    /**
     * The newest try of every entry of the connections, newest first, at most `perConnection` for each connection.
     *
     * @param list<string> $connectionIds
     * @return Collection<int, CrmDelivery>
     */
    public function latest(array $connectionIds, int $perConnection): Collection
    {
        if ($connectionIds === []) {
            return new ArrayCollection();
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM (
                 SELECT ' . self::SELECT_COLUMNS . '
                 FROM crm_deliveries
                 WHERE has(:connection_ids, toString(connection_id)) AND created_at >= now() - INTERVAL 7 DAY
                 ORDER BY attempt DESC
                 LIMIT 1 BY id
             )
             ORDER BY created_at DESC
             LIMIT ' . $perConnection . ' BY connection_id',
            ['connection_ids' => $connectionIds],
        )->rows();

        return new ArrayCollection(array_map($this->delivery(...), $rows));
    }

    /**
     * Every try of every push of the organization since the time, newest first.
     *
     * @return Collection<int, CrmDelivery>
     */
    public function pushesSince(string $organizationId, DateTimeInterface $since, int $limit): Collection
    {
        return $this->tries(
            'organization_id = :organization_id AND created_at >= :since',
            ['organization_id' => $organizationId, 'since' => $this->format($since)],
            $limit,
        );
    }

    /**
     * Every try of the pushes of the given leads, newest first.
     *
     * @param list<string> $leadUuids
     * @return Collection<int, CrmDelivery>
     */
    public function pushesOfLeads(string $organizationId, array $leadUuids): Collection
    {
        if ($leadUuids === []) {
            return new ArrayCollection();
        }

        return $this->tries(
            'organization_id = :organization_id AND has(:lead_uuids, toString(lead_uuid))',
            ['organization_id' => $organizationId, 'lead_uuids' => $leadUuids],
            5000,
        );
    }

    /**
     * Leads whose newest try on the connection was held back while the connection was paused.
     *
     * @return list<string>
     */
    public function heldLeads(string $connectionId, int $limit): array
    {
        $rows = $this->clickhouse->query(
            "SELECT toString(lead_uuid) AS lead_uuid
             FROM (
                 SELECT lead_uuid, argMax(status, (created_at, attempt)) AS newest
                 FROM crm_deliveries
                 WHERE connection_id = :connection_id AND kind = 'push' AND is_test = 0 AND lead_uuid IS NOT NULL
                 GROUP BY lead_uuid
             )
             WHERE newest = 'held'
             LIMIT " . $limit,
            ['connection_id' => $connectionId],
        )->rows();

        return array_map(static fn (array $row): string => (string) $row['lead_uuid'], $rows);
    }

    /**
     * The final try of the latest pushes of the connection, newest first: pushes still waiting for a retry or held back are left out.
     *
     * @return Collection<int, CrmDelivery>
     */
    public function finishedPushes(string $connectionId, int $limit): Collection
    {
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . "
             FROM (
                 SELECT " . self::SELECT_COLUMNS . "
                 FROM crm_deliveries
                 WHERE connection_id = :connection_id AND kind = 'push' AND is_test = 0 AND created_at >= now() - INTERVAL 1 DAY
                 ORDER BY attempt DESC
                 LIMIT 1 BY id
             )
             WHERE status IN ('sent', 'failed')
             ORDER BY created_at DESC
             LIMIT " . $limit,
            ['connection_id' => $connectionId],
        )->rows();

        return new ArrayCollection(array_map($this->delivery(...), $rows));
    }

    /**
     * Leads the connection has pushed successfully since the given time, with the id the CRM gave them.
     *
     * @return list<array{leadUuid: string, externalId: string}>
     */
    public function pushed(string $connectionId, DateTimeInterface $since): array
    {
        $rows = $this->clickhouse->query(
            "SELECT toString(lead_uuid) AS lead_uuid, argMax(external_id, created_at) AS external_id
             FROM crm_deliveries
             WHERE connection_id = :connection_id AND kind = 'push' AND status = 'sent' AND is_test = 0
               AND lead_uuid IS NOT NULL AND created_at >= :since
             GROUP BY lead_uuid",
            ['connection_id' => $connectionId, 'since' => $this->format($since)],
        )->rows();

        return array_map(
            static fn (array $row): array => ['leadUuid' => (string) $row['lead_uuid'], 'externalId' => (string) $row['external_id']],
            $rows,
        );
    }

    /**
     * @param array<string, string|list<string>> $parameters
     * @return Collection<int, CrmDelivery>
     */
    private function tries(string $where, array $parameters, int $limit): Collection
    {
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . "
             FROM crm_deliveries
             WHERE kind = 'push' AND is_test = 0 AND lead_uuid IS NOT NULL AND " . $where . '
             ORDER BY created_at DESC, attempt DESC
             LIMIT ' . $limit,
            $parameters,
        )->rows();

        return new ArrayCollection(array_map($this->delivery(...), $rows));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function delivery(array $row): CrmDelivery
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

        return new CrmDelivery(
            (string) $row['id'],
            (int) $row['attempt'],
            (string) $row['connection_id'],
            (string) $row['organization_id'],
            $row['lead_uuid'] === null ? null : (string) $row['lead_uuid'],
            (string) $row['kind'],
            (int) $row['is_test'] === 1,
            (string) $row['status'],
            (string) $row['method'],
            (string) $row['url'],
            $headers,
            (string) $row['body'],
            $row['response_code'] === null ? null : (int) $row['response_code'],
            (string) $row['response_body'],
            (string) $row['error'],
            (string) $row['external_id'],
            (string) $row['autologin'],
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
