<?php

declare(strict_types=1);

namespace App\Context\Report;

use Cycle\Database\DatabaseProviderInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class OrderModels
{
    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @param iterable<string> $orderIds
     * @return Collection<string, string>
     */
    public function of(iterable $orderIds): Collection
    {
        $ids = [];
        foreach ($orderIds as $id) {
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        if ($ids === []) {
            return new ArrayCollection();
        }

        $rows = $this->db->database()->query(
            'SELECT id::text AS id, payment_model FROM orders WHERE id = ANY(?::uuid[])',
            ['{' . implode(',', array_keys($ids)) . '}'],
        )->fetchAll();

        $models = [];
        foreach ($rows as $row) {
            $models[(string) $row['id']] = (string) $row['payment_model'];
        }

        return new ArrayCollection($models);
    }
}
