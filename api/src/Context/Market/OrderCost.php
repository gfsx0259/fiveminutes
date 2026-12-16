<?php

declare(strict_types=1);

namespace App\Context\Market;

use Cycle\Database\DatabaseProviderInterface;

final readonly class OrderCost
{
    public function __construct(private DatabaseProviderInterface $db) {}

    public function soldTotalCents(string $orderId): int
    {
        $row = $this->db->database()->query(
            'SELECT coalesce(sum(coalesce(partner_pays_cents, price_cents)), 0)::int AS total
             FROM lead_placements
             WHERE order_id = ? AND sold_at IS NOT NULL',
            [$orderId],
        )->fetch();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param list<string> $orderIds
     * @return array<string, int>
     */
    public function soldTotals(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $rows = $this->db->database()->query(
            'SELECT order_id::text AS order_id,
                    coalesce(sum(coalesce(partner_pays_cents, price_cents)), 0)::int AS total
             FROM lead_placements
             WHERE sold_at IS NOT NULL AND order_id IN (' . $placeholders . ')
             GROUP BY order_id',
            $orderIds,
        )->fetchAll();
        $totals = [];
        foreach ($rows as $row) {
            $totals[(string) $row['order_id']] = (int) $row['total'];
        }

        return $totals;
    }
}