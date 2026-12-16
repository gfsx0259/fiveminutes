<?php

declare(strict_types=1);

namespace App\Context\Report;

use Cycle\Database\DatabaseProviderInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class MoneyDays
{
    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @return Collection<int, MoneyDay>
     */
    public function of(string $organizationId, ReportWindow $window): Collection
    {
        $rows = $this->db->database()->query(
            "SELECT t.user_id::text AS account_id,
                    " . $window->pgDay('t.created_at') . " AS day_ms,
                    coalesce(sum(t.amount_cents) FILTER (WHERE t.kind = 'partner_lead_charge'), 0)::bigint AS charged,
                    coalesce(sum(t.amount_cents) FILTER (WHERE t.kind = 'buyer_lead_credit'), 0)::bigint AS credited,
                    coalesce(sum(f.amount_cents), 0)::bigint AS fee
             FROM wallet_transactions t
             LEFT JOIN wallet_transactions f ON f.lead_uuid = t.lead_uuid AND f.kind = 'org_platform_fee'
             WHERE t.organization_id = ?
               AND t.kind IN ('partner_lead_charge', 'buyer_lead_credit')
               AND t.user_id IS NOT NULL
               AND t.created_at >= ? AND t.created_at < ?
             GROUP BY t.user_id, day_ms",
            [$organizationId, $window->from, $window->to],
        )->fetchAll();

        return new ArrayCollection(array_map(
            static fn (array $row): MoneyDay => new MoneyDay(
                (string) $row['account_id'],
                (int) $row['day_ms'],
                (int) $row['charged'],
                (int) $row['credited'],
                (int) $row['fee'],
            ),
            $rows,
        ));
    }
}
