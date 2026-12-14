<?php

declare(strict_types=1);

namespace App\Context\Report;

use Beeterty\ClickHouse\Client;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class LeadTallies
{
    private const string ZERO_UUID = '00000000-0000-0000-0000-000000000000';

    public function __construct(private Client $clickhouse) {}

    /**
     * @return Collection<int, LeadTally>
     */
    public function bought(string $organizationId, ReportWindow $window): Collection
    {
        return $this->days($organizationId, $window, 'seller_id', 'sold_at', 'seller_id IS NOT NULL AND sold_at IS NOT NULL');
    }

    /**
     * @return Collection<int, LeadTally>
     */
    public function sent(string $organizationId, ReportWindow $window): Collection
    {
        return $this->days($organizationId, $window, 'buyer_id', 'created_at', "buyer_id != toUUID('" . self::ZERO_UUID . "')");
    }

    /**
     * @return Collection<int, LeadTally>
     */
    private function days(string $organizationId, ReportWindow $window, string $party, string $time, string $guard): Collection
    {
        $rows = $this->clickhouse->query(
            'SELECT toString(' . $party . ') AS party_key,
                    ' . $window->chDay($time) . ' AS day_ms,
                    ifNull(toString(ifNull(order_id, acceptance_id)), \'\') AS order_key,
                    status AS lead_status,
                    client_deposit AS lead_deposit,
                    client_rejected AS lead_rejected,
                    is_delivered AS lead_delivered,
                    count() AS lead_count
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND ' . $guard . '
               AND ' . $time . ' >= :from AND ' . $time . ' < :to
             GROUP BY party_key, day_ms, order_key, lead_status, lead_deposit, lead_rejected, lead_delivered',
            ['organization_id' => $organizationId, 'from' => $window->fromUtc(), 'to' => $window->toUtc()],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): LeadTally => new LeadTally(
                (string) $row['party_key'],
                (int) $row['day_ms'],
                (string) $row['order_key'],
                (string) $row['lead_status'],
                (int) $row['lead_count'],
                (int) $row['lead_deposit'] === 1,
                (int) $row['lead_rejected'] === 1,
                (int) $row['lead_delivered'] === 1,
            ),
            $rows,
        ));
    }

    /**
     * @return Collection<int, LeadTally>
     */
    public function grouped(string $organizationId, ReportWindow $window, bool $partner, string $dimension): Collection
    {
        $party = $partner ? 'seller_id' : 'buyer_id';
        $time = $partner ? 'sold_at' : 'created_at';
        $guard = $partner ? 'seller_id IS NOT NULL AND sold_at IS NOT NULL' : "buyer_id != toUUID('" . self::ZERO_UUID . "')";
        $key = match ($dimension) {
            'country' => 'upper(country)',
            'vertical' => 'lower(vertical)',
            'source' => 'lower(traffic_source)',
            'company' => 'toString(' . $party . ')',
            default => "''",
        };
        $order = "ifNull(toString(ifNull(order_id, acceptance_id)), '')";

        $rows = $this->clickhouse->query(
            'SELECT ' . $key . ' AS group_key,
                    ' . $order . ' AS order_key,
                    status AS lead_status,
                    client_deposit AS lead_deposit,
                    client_rejected AS lead_rejected,
                    is_delivered AS lead_delivered,
                    count() AS lead_count
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND ' . $guard . '
               AND ' . $time . ' >= :from AND ' . $time . ' < :to
             GROUP BY group_key, order_key, lead_status, lead_deposit, lead_rejected, lead_delivered',
            ['organization_id' => $organizationId, 'from' => $window->fromUtc(), 'to' => $window->toUtc()],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): LeadTally => new LeadTally(
                (string) $row['group_key'],
                0,
                (string) $row['order_key'],
                (string) $row['lead_status'],
                (int) $row['lead_count'],
                (int) $row['lead_deposit'] === 1,
                (int) $row['lead_rejected'] === 1,
                (int) $row['lead_delivered'] === 1,
            ),
            $rows,
        ));
    }
}
