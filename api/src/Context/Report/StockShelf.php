<?php

declare(strict_types=1);

namespace App\Context\Report;

use Beeterty\ClickHouse\Client;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class StockShelf
{
    public const int ARRIVALS = 5000;

    public function __construct(private Client $clickhouse) {}

    /**
     * @return Collection<int, ShelfGroup>
     */
    public function groups(string $organizationId, int $horizonMinutes): Collection
    {
        $rows = $this->clickhouse->query(
            'SELECT toString(buyer_id) AS buyer_key,
                    lower(vertical) AS vertical_key,
                    upper(country) AS country_key,
                    lower(traffic_source) AS source_key,
                    age AS age_key,
                    gender AS gender_key,
                    ifNull(toString(preset_id), \'\') AS preset_key,
                    count() AS lead_count,
                    arraySlice(arraySort(groupArray(toUnixTimestamp64Milli(created_at))), -' . self::ARRIVALS . ') AS arrivals
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND status = \'in_stock\'
               AND is_test = 0
               AND created_at >= now64(6) - toIntervalMinute(' . $horizonMinutes . ')
             GROUP BY buyer_key, vertical_key, country_key, source_key, age_key, gender_key, preset_key',
            ['organization_id' => $organizationId],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): ShelfGroup => new ShelfGroup(
                (string) $row['buyer_key'],
                (string) $row['vertical_key'],
                (string) $row['country_key'],
                (string) $row['source_key'],
                (string) $row['age_key'],
                (string) $row['gender_key'],
                (string) $row['preset_key'],
                (int) $row['lead_count'],
                array_map('intval', (array) $row['arrivals']),
            ),
            $rows,
        ));
    }

    /**
     * @param list<string> $orderIds
     * @return Collection<int, LeadTally>
     */
    public function soldThrough(string $organizationId, array $orderIds, int $days): Collection
    {
        if ($orderIds === []) {
            return new ArrayCollection();
        }

        $rows = $this->clickhouse->query(
            'SELECT concat(toString(buyer_id), \'|\', lower(vertical), \'|\', upper(country)) AS group_key,
                    toString(ifNull(order_id, acceptance_id)) AS order_key,
                    count() AS lead_count
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND sold_at >= now64(6) - toIntervalDay(' . $days . ')
               AND has(:orders, toString(ifNull(order_id, acceptance_id)))
             GROUP BY group_key, order_key',
            ['organization_id' => $organizationId, 'orders' => $orderIds],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): LeadTally => new LeadTally((string) $row['group_key'], 0, (string) $row['order_key'], 'sold', (int) $row['lead_count']),
            $rows,
        ));
    }

    /**
     * @param list<ShelfGroup> $segments
     * @return array{where: string, params: array<string, string|int>}
     */
    private function segmentMatch(string $organizationId, string $buyerId, string $vertical, string $country, array $segments, int $hours, int $horizonMinutes): array
    {
        $parts = [];
        $params = [
            'organization_id' => $organizationId,
            'buyer_id' => $buyerId,
            'vertical' => $vertical,
            'country' => $country,
        ];
        foreach (array_values($segments) as $index => $segment) {
            $suffix = strtr(sprintf('%03d', $index), '0123456789', 'abcdefghij');
            $parts[] = sprintf(
                '(lower(traffic_source) = :source_%1$s AND age = :age_%1$s AND gender = :gender_%1$s AND ifNull(toString(preset_id), \'\') = :preset_%1$s)',
                $suffix,
            );
            $params['source_' . $suffix] = $segment->trafficSource;
            $params['age_' . $suffix] = $segment->age;
            $params['gender_' . $suffix] = $segment->gender;
            $params['preset_' . $suffix] = $segment->presetId;
        }

        $where = 'organization_id = :organization_id
               AND status = \'in_stock\'
               AND is_test = 0
               AND buyer_id = :buyer_id
               AND lower(vertical) = :vertical
               AND upper(country) = :country
               AND created_at < now64(6) - toIntervalHour(' . $hours . ')
               AND created_at >= now64(6) - toIntervalMinute(' . $horizonMinutes . ')
               AND (' . implode(' OR ', $parts === [] ? ['0'] : $parts) . ')';

        return ['where' => $where, 'params' => $params];
    }

    /**
     * @param list<ShelfGroup> $segments
     */
    public function expire(string $organizationId, string $buyerId, string $vertical, string $country, array $segments, int $hours, int $horizonMinutes): int
    {
        $match = $this->segmentMatch($organizationId, $buyerId, $vertical, $country, $segments, $hours, $horizonMinutes);
        $found = (int) ($this->clickhouse->query(
            'SELECT count() AS found FROM leads FINAL WHERE ' . $match['where'],
            $match['params'],
        )->rows()[0]['found'] ?? 0);
        if ($found === 0) {
            return 0;
        }

        $this->clickhouse->execute(
            'INSERT INTO leads
             SELECT * REPLACE (\'expired\' AS status, now64(6, \'UTC\') AS updated_at)
             FROM leads FINAL
             WHERE ' . $match['where'],
            $match['params'],
        );

        return $found;
    }
}
