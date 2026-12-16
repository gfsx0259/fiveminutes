<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;
use JsonException;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * Loads a file of adapters into an organization: a new slug is added, a known one is overwritten.
 */
final readonly class CrmAdapterImporter
{
    public function __construct(
        private CrmAdapterRepository $adapters,
        private CrmAdapterSchema $schema,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return array{added: list<string>, updated: list<string>, failed: array<string, string>}
     */
    public function import(string $organizationId, string $json): array
    {
        try {
            $rows = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('File is not JSON: ' . $exception->getMessage());
        }
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new InvalidArgumentException('File must hold a list of adapters');
        }
        $result = ['added' => [], 'updated' => [], 'failed' => []];
        foreach ($rows as $row) {
            $slug = is_array($row) && is_string($row['slug'] ?? null) ? $row['slug'] : '?';
            try {
                $this->one($organizationId, $row, $result);
            } catch (InvalidArgumentException $exception) {
                $result['failed'][$slug] = $exception->getMessage();
            }
        }

        return $result;
    }

    /**
     * @param array{added: list<string>, updated: list<string>, failed: array<string, string>} $result
     */
    private function one(string $organizationId, mixed $row, array &$result): void
    {
        if (!is_array($row) || !is_string($row['slug'] ?? null) || !is_string($row['name'] ?? null)) {
            throw new InvalidArgumentException('Adapter needs a slug and a name');
        }
        $clean = $this->schema->check(
            is_array($row['fields'] ?? null) ? $row['fields'] : [],
            is_array($row['push_schema'] ?? null) ? $row['push_schema'] : [],
            is_array($row['pull_schema'] ?? null) ? $row['pull_schema'] : null,
        );
        $now = $this->clock->now();
        $adapter = $this->adapters->findBySlug($organizationId, $row['slug']);
        if ($adapter === null) {
            $adapter = new CrmAdapter(
                $this->uuids->uuid4()->toString(),
                $organizationId,
                $row['slug'],
                $row['name'],
                $clean['fields'],
                $clean['push'],
                $clean['pull'],
                true,
                $now,
                $now,
            );
            $result['added'][] = $row['slug'];
        } else {
            $adapter->revise($row['slug'], $row['name'], $clean['fields'], $clean['push'], $clean['pull'], $adapter->isActive(), $now);
            $result['updated'][] = $row['slug'];
        }
        $this->entityManager->persist($adapter);
        $this->entityManager->run();
    }
}
