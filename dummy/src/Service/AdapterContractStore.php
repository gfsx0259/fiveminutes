<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\AdapterContractConflict;
use App\RequestPath;
use App\ValueObject\AdapterContract;
use Cycle\Database\DatabaseProviderInterface;

final readonly class AdapterContractStore
{
    private const string COLUMNS = 'slug, required_headers, required_fields, ingest_path, status_path, status_template, status_values, ingest_template, ingest_reject_template, deposit_path, deposit_template';

    public function __construct(
        private DatabaseProviderInterface $databaseProvider,
    ) {}

    public function find(string $slug): ?AdapterContract
    {
        return $this->fetch($slug);
    }

    public function findByIngestPath(string $path): ?AdapterContract
    {
        return $this->findByPathColumn('ingest_path', $path);
    }

    public function findByStatusPath(string $path): ?AdapterContract
    {
        return $this->findByPathColumn('status_path', $path);
    }

    public function findByDepositPath(string $path): ?AdapterContract
    {
        return $this->findByPathColumn('deposit_path', $path);
    }

    /**
     * Status vs FTD poll. Extra query/body keys on deposit_path win when they share a pathname.
     *
     * @param array<string, string> $params
     * @return array{contract: AdapterContract, side: 'status'|'deposit'}|null
     */
    public function matchPoll(string $path, array $params): ?array
    {
        $deposit = $this->findByDepositPath($path);
        $status = $this->findByStatusPath($path);
        if ($deposit === null && $status === null) {
            return null;
        }

        $depositScore = $deposit !== null ? RequestPath::queryScore($deposit->depositPath, $params) : -1;
        $statusScore = $status !== null ? RequestPath::queryScore($status->statusPath, $params) : -1;

        if ($deposit !== null && $depositScore > $statusScore) {
            return ['contract' => $deposit, 'side' => 'deposit'];
        }
        if ($status !== null) {
            return ['contract' => $status, 'side' => 'status'];
        }

        assert($deposit !== null);

        return ['contract' => $deposit, 'side' => 'deposit'];
    }

    /**
     * @return list<AdapterContract>
     */
    public function all(): array
    {
        $rows = $this->databaseProvider->database()->query(
            'SELECT ' . self::COLUMNS . ' FROM adapter_contracts ORDER BY slug',
        )->fetchAll();

        $contracts = [];
        foreach ($rows as $row) {
            $contracts[] = $this->fromRow($row);
        }

        return $contracts;
    }

    /**
     * @param list<string> $requiredHeaders
     * @param list<string> $requiredFields
     * @param array<string, mixed>|list<mixed>|null $statusTemplate
     * @param list<string> $statusValues
     * @param array<string, mixed>|list<mixed>|null $ingestTemplate
     * @param array<string, mixed>|list<mixed>|null $ingestRejectTemplate
     * @param array<string, mixed>|list<mixed>|null $depositTemplate
     */
    public function upsert(
        string $slug,
        array $requiredHeaders,
        array $requiredFields,
        ?string $ingestPath,
        ?string $statusPath,
        ?array $statusTemplate,
        array $statusValues = [],
        ?array $ingestTemplate = null,
        ?array $ingestRejectTemplate = null,
        ?string $depositPath = null,
        ?array $depositTemplate = null,
    ): AdapterContract {
        $headers = $this->stringList($requiredHeaders);
        $fields = $this->stringList($requiredFields);
        $values = $this->stringList($statusValues);
        $ingestPath = $this->normalizeStoredTemplate($ingestPath);
        $statusPath = $this->normalizeStoredTemplate($statusPath);
        $depositPath = $this->normalizeStoredTemplate($depositPath);
        $statusTemplate = $this->normalizeJsonTemplate($statusTemplate);
        $ingestTemplate = $this->normalizeJsonTemplate($ingestTemplate);
        $ingestRejectTemplate = $this->normalizeJsonTemplate($ingestRejectTemplate);
        $depositTemplate = $this->normalizeJsonTemplate($depositTemplate);

        $this->assertDistinctPaths($ingestPath, $statusPath, $depositPath);
        $this->assertPathFree($ingestPath, $slug);
        $this->assertPathFree($statusPath, $slug);
        $this->assertPathFree($depositPath, $slug);

        $this->databaseProvider->database()->execute(
            'INSERT INTO adapter_contracts (
                slug, required_headers, required_fields, ingest_path, status_path,
                status_template, status_values, ingest_template, ingest_reject_template,
                deposit_path, deposit_template
             )
             VALUES (?, CAST(? AS jsonb), CAST(? AS jsonb), ?, ?, CAST(? AS jsonb), CAST(? AS jsonb), CAST(? AS jsonb), CAST(? AS jsonb), ?, CAST(? AS jsonb))
             ON CONFLICT (slug) DO UPDATE SET
                required_headers = EXCLUDED.required_headers,
                required_fields = EXCLUDED.required_fields,
                ingest_path = EXCLUDED.ingest_path,
                status_path = EXCLUDED.status_path,
                status_template = EXCLUDED.status_template,
                status_values = EXCLUDED.status_values,
                ingest_template = EXCLUDED.ingest_template,
                ingest_reject_template = EXCLUDED.ingest_reject_template,
                deposit_path = EXCLUDED.deposit_path,
                deposit_template = EXCLUDED.deposit_template,
                updated_at = NOW()',
            [
                $slug,
                json_encode($headers, JSON_THROW_ON_ERROR),
                json_encode($fields, JSON_THROW_ON_ERROR),
                $ingestPath,
                $statusPath,
                $this->jsonb($statusTemplate),
                json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                $this->jsonb($ingestTemplate),
                $this->jsonb($ingestRejectTemplate),
                $depositPath,
                $this->jsonb($depositTemplate),
            ],
        );

        return new AdapterContract(
            $slug,
            $headers,
            $fields,
            $ingestPath,
            $statusPath,
            $statusTemplate,
            $values,
            $ingestTemplate,
            $ingestRejectTemplate,
            $depositPath,
            $depositTemplate,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(AdapterContract $contract): array
    {
        return [
            'slug' => $contract->slug,
            'ingest_path' => $contract->ingestPath,
            'status_path' => $contract->statusPath,
            'required_headers' => $contract->requiredHeaders,
            'required_fields' => $contract->requiredFields,
            'status_template' => $contract->statusTemplate,
            'status_values' => $this->resolvedStatusValues($contract),
            'ingest_template' => $contract->ingestTemplate,
            'ingest_reject_template' => $contract->ingestRejectTemplate,
            'deposit_path' => $contract->depositPath,
            'deposit_template' => $contract->depositTemplate,
        ];
    }

    private function findByPathColumn(string $column, string $path): ?AdapterContract
    {
        $path = RequestPath::normalize($path);
        if ($path === '') {
            return null;
        }

        $column = match ($column) {
            'ingest_path', 'status_path', 'deposit_path' => $column,
            default => throw new \InvalidArgumentException('Unknown path column.'),
        };

        $row = $this->databaseProvider->database()->query(
            'SELECT ' . self::COLUMNS . " FROM adapter_contracts WHERE split_part({$column}, '?', 1) = ?",
            [$path],
        )->fetch();

        if (!is_array($row)) {
            return null;
        }

        return $this->fromRow($row);
    }

    private function normalizeStoredTemplate(?string $path): ?string
    {
        $template = RequestPath::template($path);
        if ($template === null) {
            return null;
        }

        if (RequestPath::isReserved($template)) {
            $normalized = RequestPath::normalize($template);
            throw new AdapterContractConflict("Path {$normalized} is reserved for the dummy admin API.");
        }

        return $template;
    }

    /**
     * @param array<string, mixed>|list<mixed>|null $template
     * @return array<string, mixed>|list<mixed>|null
     */
    private function normalizeJsonTemplate(?array $template): ?array
    {
        if ($template === null || $template === []) {
            return null;
        }

        return $template;
    }

    private function assertDistinctPaths(?string $ingestPath, ?string $statusPath, ?string $depositPath): void
    {
        $ingest = $ingestPath === null ? null : RequestPath::normalize($ingestPath);
        $status = $statusPath === null ? null : RequestPath::normalize($statusPath);
        $deposit = $depositPath === null ? null : RequestPath::normalize($depositPath);

        if ($ingest !== null && $status !== null && $ingest === $status) {
            throw new AdapterContractConflict('Ingest and status must use different paths.');
        }
        if ($ingest !== null && $deposit !== null && $ingest === $deposit) {
            throw new AdapterContractConflict('Ingest and deposits must use different paths.');
        }
    }

    private function assertPathFree(?string $path, string $slug): void
    {
        if ($path === null) {
            return;
        }

        foreach (['ingest_path', 'status_path', 'deposit_path'] as $column) {
            $existing = $this->findByPathColumn($column, $path);
            if ($existing !== null && $existing->slug !== $slug) {
                throw new AdapterContractConflict(
                    "Path {$path} is already used by adapter {$existing->slug}.",
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fromRow(array $row): AdapterContract
    {
        $ingest = $row['ingest_path'] ?? null;
        $status = $row['status_path'] ?? null;
        $deposit = $row['deposit_path'] ?? null;

        return new AdapterContract(
            (string) $row['slug'],
            $this->stringList($this->jsonList($row['required_headers'] ?? [])),
            $this->stringList($this->jsonList($row['required_fields'] ?? [])),
            is_string($ingest) && $ingest !== '' ? $ingest : null,
            is_string($status) && $status !== '' ? $status : null,
            $this->jsonObject($row['status_template'] ?? null),
            $this->stringList($this->jsonList($row['status_values'] ?? [])),
            $this->jsonObject($row['ingest_template'] ?? null),
            $this->jsonObject($row['ingest_reject_template'] ?? null),
            is_string($deposit) && $deposit !== '' ? $deposit : null,
            $this->jsonObject($row['deposit_template'] ?? null),
        );
    }

    private function fetch(string $slug): ?AdapterContract
    {
        $row = $this->databaseProvider->database()->query(
            'SELECT ' . self::COLUMNS . ' FROM adapter_contracts WHERE slug = ?',
            [$slug],
        )->fetch();

        if (!is_array($row)) {
            return null;
        }

        return $this->fromRow($row);
    }

    /**
     * @param array<string, mixed>|list<mixed>|null $template
     */
    private function jsonb(?array $template): string
    {
        return $template === null
            ? 'null'
            : json_encode($template, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return list<string>
     */
    public function resolvedStatusValues(?AdapterContract $contract): array
    {
        $values = $contract?->statusValues ?? [];

        return $values === [] ? LeadStore::DEFAULT_STATUS_VALUES : $values;
    }

    /**
     * @return array<string, mixed>|list<mixed>|null
     */
    private function jsonObject(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value === [] ? null : $value;
        }

        if (!is_string($value) || $value === '' || $value === 'null') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) && $decoded !== [] ? $decoded : null;
    }

    /**
     * @return list<string>
     */
    private function jsonList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        if (!is_string($value) || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @param list<mixed> $values
     * @return list<string>
     */
    private function stringList(array $values): array
    {
        $list = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                continue;
            }
            $item = trim($value);
            if ($item !== '') {
                $list[] = $item;
            }
        }

        return array_values(array_unique($list));
    }
}
