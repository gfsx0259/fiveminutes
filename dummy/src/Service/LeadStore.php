<?php

declare(strict_types=1);

namespace App\Service;

use Cycle\Database\DatabaseProviderInterface;
use RuntimeException;

final readonly class LeadStore
{
    public const string STATUS_NEW = 'new';
    public const string STATUS_APPROVED = 'approved';
    public const string STATUS_REJECTED = 'rejected';
    public const string STATUS_UNAVAILABLE = 'unavailable';
    public const string STATUS_NOT_INTERESTED = 'not_interested';
    public const string STATUS_INVALID_DATA = 'invalid_data';

    public const array DEFAULT_STATUS_VALUES = [
        self::STATUS_NEW,
        self::STATUS_APPROVED,
        self::STATUS_UNAVAILABLE,
        self::STATUS_NOT_INTERESTED,
        self::STATUS_INVALID_DATA,
    ];

    public const array MANUAL_STATUSES = self::DEFAULT_STATUS_VALUES;

    public function __construct(
        private DatabaseProviderInterface $databaseProvider,
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $rejection
     * @return array{id: int, external_id: string, adapter_slug: ?string, status: string, created_at: string, headers: array<string, string>, request_path: ?string, rejection: ?array<string, mixed>}
     */
    public function upsert(
        string $externalId,
        array $payload,
        array $headers,
        ?string $adapterSlug,
        string $requestPath,
        string $status = self::STATUS_NEW,
        ?array $rejection = null,
    ): array {
        $this->databaseProvider->database()->execute(
            'INSERT INTO leads (external_id, payload, headers, adapter_slug, status, request_path, rejection)
             VALUES (?, CAST(? AS jsonb), CAST(? AS jsonb), ?, ?, ?, CAST(? AS jsonb))
             ON CONFLICT (external_id) DO UPDATE SET
                payload = EXCLUDED.payload,
                headers = EXCLUDED.headers,
                adapter_slug = EXCLUDED.adapter_slug,
                request_path = EXCLUDED.request_path,
                status = EXCLUDED.status,
                rejection = EXCLUDED.rejection',
            [
                $externalId,
                json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                json_encode($headers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $adapterSlug,
                $status,
                $requestPath,
                $rejection === null ? null : json_encode($rejection, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ],
        );

        $row = $this->find($externalId);
        if ($row === null) {
            throw new RuntimeException('Lead was upserted but could not be read back.');
        }

        return $row;
    }

    /**
     * Accepted leads for a partner status poll. Ingest 422s (rejection set) stay out.
     *
     * @return list<array<string, mixed>>
     */
    public function forStatusPoll(string $adapterSlug): array
    {
        $rows = $this->databaseProvider->database()->query(
            "SELECT id, external_id, adapter_slug, status, deposited, created_at, payload, request_path
             FROM leads
             WHERE adapter_slug = ? AND COALESCE(rejection, 'null'::jsonb) = 'null'::jsonb
             ORDER BY created_at, id",
            [$adapterSlug],
        )->fetchAll();

        $leads = [];
        foreach ($rows as $row) {
            $leads[] = $this->statusBag($row);
        }

        return $leads;
    }

    /**
     * Accepted leads marked FTD for a partner deposit poll.
     *
     * @return list<array<string, mixed>>
     */
    public function forDepositPoll(string $adapterSlug): array
    {
        $rows = $this->databaseProvider->database()->query(
            "SELECT id, external_id, adapter_slug, status, deposited, created_at, payload, request_path
             FROM leads
             WHERE adapter_slug = ?
               AND COALESCE(rejection, 'null'::jsonb) = 'null'::jsonb
               AND deposited IS TRUE
             ORDER BY created_at, id",
            [$adapterSlug],
        )->fetchAll();

        $leads = [];
        foreach ($rows as $row) {
            $leads[] = $this->statusBag($row);
        }

        return $leads;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->databaseProvider->database()->query(
            'SELECT id, external_id, adapter_slug, status, deposited, created_at, payload, headers, request_path, rejection
             FROM leads WHERE id = ?',
            [$id],
        )->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @param list<string> $allowed
     * @return array<string, mixed>|null
     */
    public function updateStatus(int $id, string $status, array $allowed = self::DEFAULT_STATUS_VALUES): ?array
    {
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException(
                'Status must be one of: ' . implode(', ', $allowed),
            );
        }

        $updated = $this->databaseProvider->database()->execute(
            "UPDATE leads SET status = ? WHERE id = ? AND COALESCE(rejection, 'null'::jsonb) = 'null'::jsonb",
            [$status, $id],
        );

        if ($updated === 0) {
            return null;
        }

        $row = $this->databaseProvider->database()->query(
            'SELECT id, external_id, adapter_slug, status, deposited, created_at, payload, headers, request_path, rejection
             FROM leads WHERE id = ?',
            [$id],
        )->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function updateDeposited(int $id, bool $deposited): ?array
    {
        $updated = $this->databaseProvider->database()->execute(
            "UPDATE leads SET deposited = CAST(? AS boolean) WHERE id = ? AND COALESCE(rejection, 'null'::jsonb) = 'null'::jsonb",
            [$deposited ? 'true' : 'false', $id],
        );

        if ($updated === 0) {
            return null;
        }

        return $this->findById($id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $rows = $this->databaseProvider->database()->query(
            'SELECT id, external_id, adapter_slug, status, deposited, created_at, payload, headers, request_path, rejection
             FROM leads ORDER BY created_at DESC',
        )->fetchAll();

        $leads = [];
        foreach ($rows as $row) {
            $leads[] = $this->hydrate($row);
        }

        return $leads;
    }

    public function exists(string $externalId): bool
    {
        $id = $this->databaseProvider->database()->query(
            'SELECT id FROM leads WHERE external_id = ?',
            [$externalId],
        )->fetchColumn();

        return $id !== false && $id !== null;
    }

    /**
     * @return array{id: int, external_id: string, adapter_slug: ?string, status: string, deposited: bool, created_at: string, headers: array<string, string>, request_path: ?string, rejection: ?array<string, mixed>}|null
     */
    private function find(string $externalId): ?array
    {
        $row = $this->databaseProvider->database()->query(
            'SELECT id, external_id, adapter_slug, status, deposited, created_at, headers, request_path, rejection
             FROM leads WHERE external_id = ?',
            [$externalId],
        )->fetch();

        if ($row === false || $row === null) {
            return null;
        }

        $slug = $row['adapter_slug'] ?? null;
        $requestPath = $row['request_path'] ?? null;

        return [
            'id' => (int) $row['id'],
            'external_id' => (string) $row['external_id'],
            'adapter_slug' => is_string($slug) && $slug !== '' ? $slug : null,
            'status' => (string) $row['status'],
            'deposited' => $this->asBool($row['deposited'] ?? false),
            'created_at' => $this->formatTimestamp($row['created_at']),
            'headers' => $this->jsonMap($row['headers'] ?? []),
            'request_path' => is_string($requestPath) && $requestPath !== '' ? $requestPath : null,
            'rejection' => $this->jsonMapOrNull($row['rejection'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $slug = $row['adapter_slug'] ?? null;
        $requestPath = $row['request_path'] ?? null;

        $payload = $this->jsonMap($row['payload'] ?? []);

        return [
            ...$payload,
            'id' => (int) $row['id'],
            'external_id' => (string) $row['external_id'],
            'adapter_slug' => is_string($slug) && $slug !== '' ? $slug : null,
            'status' => (string) $row['status'],
            'deposited' => $this->asBool($row['deposited'] ?? false),
            'created_at' => $this->formatTimestamp($row['created_at']),
            'headers' => $this->jsonMap($row['headers'] ?? []),
            'request_path' => is_string($requestPath) && $requestPath !== '' ? $requestPath : null,
            'rejection' => $this->jsonMapOrNull($row['rejection'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function statusBag(array $row): array
    {
        $payload = $this->jsonMap($row['payload'] ?? []);

        $createdAt = $this->formatTimestamp($row['created_at']);
        $createdSql = $this->formatSqlTimestamp($row['created_at']);
        $externalId = (string) $row['external_id'];
        $deposited = $this->asBool($row['deposited'] ?? false) ? 1 : 0;

        return [
            ...$payload,
            'id' => (int) $row['id'],
            'external_id' => $externalId,
            'status' => (string) $row['status'],
            'deposited' => $deposited,
            'depositor' => $deposited,
            'acq' => $deposited,
            'created_at' => $createdAt,
            'registration_date' => $createdAt,
            'created' => $createdSql,
            'updated' => $createdSql,
            'regtime' => $this->unixTimestamp($row['created_at']),
            'request_path' => (string) ($row['request_path'] ?? ''),
            'uniqueid' => $payload['uniqueid'] ?? $externalId,
            'customer_id' => $payload['customer_id'] ?? ('PL-' . $externalId),
            'firstname' => $payload['firstname'] ?? $payload['fname'] ?? $payload['first_name'] ?? '',
            'lastname' => $payload['lastname'] ?? $payload['last_name'] ?? '',
            'ip' => $payload['ip'] ?? $payload['userip'] ?? '',
            'country' => $payload['country'] ?? $payload['countrcode'] ?? '',
            'link_id' => $payload['link_id'] ?? $payload['MPC_1'] ?? $payload['public_id'] ?? $payload['lead_id'] ?? '',
            'MPC_1' => $payload['MPC_1'] ?? $payload['link_id'] ?? $payload['public_id'] ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonMap(mixed $value): array
    {
        return $this->jsonMapOrNull($value) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function jsonMapOrNull(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value === [] ? null : $value;
        }

        if (!is_string($value)) {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) && $decoded !== [] ? $decoded : null;
    }

    private function asBool(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 't' || $value === 'true';
    }

    private function formatTimestamp(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        return (string) $value;
    }

    private function formatSqlTimestamp(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        $parsed = strtotime((string) $value);

        return $parsed === false ? (string) $value : date('Y-m-d H:i:s', $parsed);
    }

    private function unixTimestamp(mixed $value): int
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        $parsed = strtotime((string) $value);

        return $parsed === false ? 0 : $parsed;
    }
}
