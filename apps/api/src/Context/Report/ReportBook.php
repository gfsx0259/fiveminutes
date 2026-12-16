<?php

declare(strict_types=1);

namespace App\Context\Report;

use Cycle\Database\DatabaseProviderInterface;
use InvalidArgumentException;

final readonly class ReportBook
{
    private const array KEYS = [
        'country' => "upper(coalesce(p.country, ''))",
        'vertical' => "lower(coalesce(p.vertical, ''))",
        'source' => "lower(coalesce(p.traffic_source, ''))",
        'model' => "lower(coalesce(o.payment_model, ''))",
        'company' => 't.user_id::text',
    ];

    public function __construct(
        private LeadTallies $tallies,
        private OrderModels $models,
        private DatabaseProviderInterface $db,
    ) {}

    /**
     * @return list<array<string, int|string>>
     */
    public function rows(string $organizationId, ReportWindow $window, string $group, string $role): array
    {
        if (!isset(self::KEYS[$group]) || !in_array($role, ['partner', 'buyer'], true)) {
            throw new InvalidArgumentException('Group or role is not known');
        }
        $partner = $role === 'partner';

        $tallies = $this->tallies->grouped($organizationId, $window, $partner, $group);
        $models = $this->models->of($tallies->map(static fn (LeadTally $tally): string => $tally->orderId)->toArray());

        $rows = [];
        foreach ($tallies as $tally) {
            $key = $group === 'model' ? (string) ($models->get($tally->orderId) ?? '') : $tally->key;
            $row = &$this->row($rows, $key);
            if ($partner || $tally->isSold()) {
                $row['sold'] += $tally->count;
            }
            $row['leads'] += $tally->count;
            match ($tally->outcome($models->get($tally->orderId))) {
                'approved' => $row['approved'] += $tally->count,
                'rejected' => $row['rejected'] += $tally->count,
                'waiting' => $row['waiting'] += $tally->count,
                default => null,
            };
            unset($row);
        }

        foreach ($this->money($organizationId, $window, $group, $partner) as $found) {
            $row = &$this->row($rows, (string) $found['group_key']);
            $row[$partner ? 'spendCents' : 'earnedCents'] += (int) $found['amount'];
            $row['feeCents'] += (int) $found['fee'];
            unset($row);
        }

        $labels = $group === 'company' ? $this->companies(array_keys($rows)) : [];
        foreach ($rows as $key => &$row) {
            $row['label'] = $this->label($group, (string) $key, $labels);
        }
        unset($row);

        $list = array_values($rows);
        usort($list, static fn (array $left, array $right): int => [$right['leads'], $right['spendCents'] + $right['earnedCents']] <=> [$left['leads'], $left['spendCents'] + $left['earnedCents']]);

        return $list;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function money(string $organizationId, ReportWindow $window, string $group, bool $partner): array
    {
        return $this->db->database()->query(
            'SELECT ' . self::KEYS[$group] . " AS group_key, coalesce(sum(t.amount_cents), 0)::bigint AS amount, coalesce(sum(f.amount_cents), 0)::bigint AS fee
             FROM wallet_transactions t
             LEFT JOIN wallet_transactions f ON f.lead_uuid = t.lead_uuid AND f.kind = 'org_platform_fee'
             LEFT JOIN orders o ON o.id = t.order_id
             LEFT JOIN presets p ON p.id = o.preset_id
             WHERE t.organization_id = ? AND t.kind = ? AND t.created_at >= ? AND t.created_at < ?
             GROUP BY group_key",
            [$organizationId, $partner ? 'partner_lead_charge' : 'buyer_lead_credit', $window->from, $window->to],
        )->fetchAll();
    }

    /**
     * @param list<int|string> $ids
     * @return array<string, string>
     */
    private function companies(array $ids): array
    {
        $uuids = array_values(array_filter(array_map('strval', $ids), static fn (string $id): bool => preg_match('/^[0-9a-f-]{36}$/', $id) === 1));
        if ($uuids === []) {
            return [];
        }
        $rows = $this->db->database()->query(
            "SELECT u.id::text AS id, coalesce(nullif(c.name, ''), nullif(u.name, ''), u.email) AS label
             FROM users u LEFT JOIN companies c ON c.account_id = u.id
             WHERE u.id = ANY(?::uuid[])",
            ['{' . implode(',', $uuids) . '}'],
        )->fetchAll();
        $labels = [];
        foreach ($rows as $row) {
            $labels[(string) $row['id']] = (string) $row['label'];
        }

        return $labels;
    }

    /**
     * @param array<string, string> $labels
     */
    private function label(string $group, string $key, array $labels): string
    {
        if ($key === '') {
            return 'Unknown';
        }

        return match ($group) {
            'company' => $labels[$key] ?? $key,
            'model', 'country' => strtoupper($key),
            default => ucfirst($key),
        };
    }

    /**
     * @param array<string, array<string, int|string>> $rows
     * @return array<string, int|string>
     */
    private function &row(array &$rows, string $key): array
    {
        if (!isset($rows[$key])) {
            $rows[$key] = [
                'key' => $key,
                'label' => '',
                'leads' => 0,
                'sold' => 0,
                'approved' => 0,
                'rejected' => 0,
                'waiting' => 0,
                'spendCents' => 0,
                'earnedCents' => 0,
                'feeCents' => 0,
            ];
        }

        return $rows[$key];
    }
}
