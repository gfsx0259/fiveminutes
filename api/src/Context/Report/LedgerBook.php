<?php

declare(strict_types=1);

namespace App\Context\Report;

use Cycle\Database\DatabaseProviderInterface;

final readonly class LedgerBook
{
    public const int LIMIT = 10000;
    private const int HOURLY_DAYS = 3;

    private const array TYPES = [
        'partner_lead_charge' => 'charge',
        'buyer_lead_credit' => 'buyer_credit',
        'deposit' => 'deposit',
        'withdrawal' => 'withdrawal',
        'withdrawal_return' => 'withdrawal_return',
        'adjustment' => 'adjustment',
    ];

    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @return array{entries: list<array<string, int|string|null>>, truncated: bool}
     */
    public function entries(string $organizationId, ReportWindow $window, ?string $accountId): array
    {
        $zone = $window->zone->getName();
        $hourlyFrom = $window->to->setTimezone($window->zone)->modify('-' . self::HOURLY_DAYS . ' days')->setTime(0, 0);
        $parameters = [$hourlyFrom, $zone, $zone, $organizationId, $window->from];
        $scope = '';
        if ($accountId !== null) {
            $scope = ' AND t.user_id = ?';
            $parameters[] = $accountId;
        }
        $parameters[] = self::LIMIT + 1;

        $rows = $this->db->database()->query(
            "WITH tx AS (
                SELECT t.id, t.user_id, t.kind, t.created_at, t.metadata,
                       CASE WHEN t.created_at >= ? THEN date_trunc('hour', t.created_at)
                            ELSE date_trunc('day', t.created_at AT TIME ZONE ?) AT TIME ZONE ? END AS bucket,
                       CASE WHEN t.direction = 'credit' THEN t.amount_cents ELSE -t.amount_cents END AS signed,
                       coalesce(f.amount_cents, 0) AS fee,
                       CASE WHEN t.kind IN ('partner_lead_charge', 'buyer_lead_credit') THEN coalesce(p.price_cents, 0) ELSE 0 END AS catalog,
                       CASE WHEN t.kind IN ('partner_lead_charge', 'buyer_lead_credit') THEN coalesce(p.partner_pays_cents, p.price_cents, 0) ELSE 0 END AS partner_pays
                FROM wallet_transactions t
                LEFT JOIN wallet_transactions f
                       ON f.lead_uuid = t.lead_uuid AND f.kind = 'org_platform_fee' AND t.kind IN ('partner_lead_charge', 'buyer_lead_credit')
                LEFT JOIN lead_placements p
                       ON p.lead_uuid = t.lead_uuid AND t.kind IN ('partner_lead_charge', 'buyer_lead_credit')
                WHERE t.organization_id = ? AND t.user_id IS NOT NULL AND t.created_at >= ?" . $scope . "
             ), run AS (
                SELECT tx.*, u.balance - coalesce(sum(tx.signed) OVER (
                           PARTITION BY tx.user_id ORDER BY tx.created_at, tx.id ROWS BETWEEN 1 FOLLOWING AND UNBOUNDED FOLLOWING
                       ), 0) AS balance_after
                FROM tx
                JOIN users u ON u.id = tx.user_id
             )
             SELECT * FROM (
                SELECT r.id::text AS id,
                       (extract(epoch FROM r.created_at) * 1000)::bigint AS at_ms,
                       r.user_id::text AS account_id,
                       r.kind::text AS kind,
                       r.signed::bigint AS amount,
                       r.balance_after::bigint AS balance_after,
                       0 AS fee,
                       0 AS catalog,
                       0 AS partner_pays,
                       0 AS leads,
                       coalesce(nullif(fr.payout_reference, ''), nullif(fr.reference, ''), r.metadata->>'reference', '') AS reference,
                       coalesce(fr.note, r.metadata->>'reason', r.metadata->>'note', '') AS note,
                       coalesce(fr.resolved_by, r.metadata->>'by', 'System') AS by_who,
                       fr.wallet_id::text AS wallet_id
                FROM run r
                LEFT JOIN funds_requests fr
                       ON fr.id = CASE WHEN r.metadata->>'funds_request' ~ '^[0-9a-f-]{36}$' THEN (r.metadata->>'funds_request')::uuid END
                WHERE r.kind NOT IN ('partner_lead_charge', 'buyer_lead_credit')
                UNION ALL
                SELECT md5(r.user_id::text || r.kind::text || r.bucket::text) AS id,
                       (extract(epoch FROM max(r.created_at)) * 1000)::bigint AS at_ms,
                       r.user_id::text AS account_id,
                       r.kind::text AS kind,
                       sum(r.signed)::bigint AS amount,
                       (array_agg(r.balance_after ORDER BY r.created_at DESC, r.id DESC))[1]::bigint AS balance_after,
                       sum(r.fee)::bigint AS fee,
                       sum(r.catalog)::bigint AS catalog,
                       sum(r.partner_pays)::bigint AS partner_pays,
                       count(*)::int AS leads,
                       '' AS reference,
                       '' AS note,
                       'System' AS by_who,
                       NULL::text AS wallet_id
                FROM run r
                WHERE r.kind IN ('partner_lead_charge', 'buyer_lead_credit')
                GROUP BY r.user_id, r.kind, r.bucket
             ) rows
             ORDER BY at_ms DESC, id DESC
             LIMIT ?",
            $parameters,
        )->fetchAll();

        $truncated = count($rows) > self::LIMIT;
        $entries = [];
        foreach (array_slice($rows, 0, self::LIMIT) as $row) {
            $type = self::TYPES[(string) $row['kind']] ?? 'adjustment';
            $leads = (int) $row['leads'];
            $catalog = (int) $row['catalog'];
            $partnerPays = (int) $row['partner_pays'];
            $entries[] = [
                'id' => (string) $row['id'],
                'at' => (int) $row['at_ms'],
                'accountId' => (string) $row['account_id'],
                'type' => $type,
                'amountCents' => (int) $row['amount'],
                'balanceAfterCents' => (int) $row['balance_after'],
                'feeCents' => (int) $row['fee'],
                'catalogCents' => $catalog,
                'discountCents' => max(0, $catalog - $partnerPays),
                'leads' => $leads,
                'reference' => $this->reference($type, $leads, (string) $row['reference']),
                'note' => (string) $row['note'],
                'by' => (string) $row['by_who'],
                'walletId' => $row['wallet_id'] === null ? null : (string) $row['wallet_id'],
            ];
        }

        return ['entries' => $entries, 'truncated' => $truncated];
    }

    private function reference(string $type, int $leads, string $stored): string
    {
        $noun = $leads === 1 ? 'lead' : 'leads';

        return match ($type) {
            'charge' => $leads . ' ' . $noun . ' delivered',
            'buyer_credit' => $leads . ' ' . $noun . ' paid',
            default => $stored,
        };
    }
}
