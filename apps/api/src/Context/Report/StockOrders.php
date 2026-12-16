<?php

declare(strict_types=1);

namespace App\Context\Report;

use Cycle\Database\DatabaseProviderInterface;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class StockOrders
{
    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @return Collection<string, string>
     */
    public function modelsSince(string $organizationId, DateTimeInterface $since): Collection
    {
        $rows = $this->db->database()->query(
            'SELECT id::text AS id, payment_model FROM orders WHERE organization_id = ? AND stock = true AND updated_at >= ?',
            [$organizationId, $since],
        )->fetchAll();

        $models = [];
        foreach ($rows as $row) {
            $models[(string) $row['id']] = (string) $row['payment_model'];
        }

        return new ArrayCollection($models);
    }
}
