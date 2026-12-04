<?php

declare(strict_types=1);

namespace App\Context\Lead;

use Beeterty\ClickHouse\Client;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Conversion rollups from ClickHouse.
 * Live reads use leads FINAL; the stats table is a rebuilt cache for bulk views.
 */
final class ConversionStatsRepository
{
    private const string ZERO_UUID = '00000000-0000-0000-0000-000000000000';

    public function __construct(private Client $clickhouse) {}

    /**
     * Affiliate (buyer) CR for one segment — used when approving an offer.
     */
    public function forBuyerSegment(
        string $organizationId,
        string $buyerId,
        string $vertical,
        string $country,
        string $trafficSource,
    ): ConversionStats {
        return $this->segment('buyer_id', $organizationId, $buyerId, $vertical, $country, $trafficSource);
    }

    /**
     * Partner (seller) CR for one segment.
     */
    public function forPartnerSegment(
        string $organizationId,
        string $partnerId,
        string $vertical,
        string $country,
        string $trafficSource,
    ): ConversionStats {
        return $this->segment('seller_id', $organizationId, $partnerId, $vertical, $country, $trafficSource);
    }

    /**
     * Bulk affiliate stats keyed by "buyerId|vertical|country|trafficSource".
     *
     * @param list<string> $buyerIds
     * @return array<string, ConversionStats>
     */
    public function forBuyers(string $organizationId, array $buyerIds): array
    {
        $buyerIds = array_values(array_unique(array_filter($buyerIds)));
        if ($buyerIds === []) {
            return [];
        }

        $params = ['organization_id' => $organizationId];
        $placeholders = [];
        foreach ($buyerIds as $index => $buyerId) {
            $key = 'buyer_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $buyerId;
        }

        $rows = $this->clickhouse->query(
            'SELECT
                buyer_id,
                vertical,
                country,
                traffic_source,
                countIf(status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')) AS sold,
                countIf(status = \'approved\') AS approved,
                countIf(status = \'rejected\') AS rejected,
                countIf(status = \'sold\') AS waiting
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND buyer_id IN (' . implode(', ', $placeholders) . ')
               AND status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')
             GROUP BY buyer_id, vertical, country, traffic_source',
            $params,
        )->rows();

        $out = [];
        foreach ($rows as $row) {
            $key = $this->key(
                (string) $row['buyer_id'],
                (string) ($row['vertical'] ?? ''),
                (string) ($row['country'] ?? ''),
                (string) ($row['traffic_source'] ?? ''),
            );
            $out[$key] = new ConversionStats(
                (int) ($row['sold'] ?? 0),
                (int) ($row['approved'] ?? 0),
                (int) ($row['rejected'] ?? 0),
                (int) ($row['waiting'] ?? 0),
            );
        }

        return $out;
    }

    /**
     * Rebuild the daily aggregate cache for one organization (buyer + partner roles).
     */
    public function rebuildOrganization(string $organizationId): void
    {
        $this->clickhouse->execute(
            'ALTER TABLE lead_conversion_stats DELETE WHERE organization_id = :organization_id',
            ['organization_id' => $organizationId],
        );

        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');

        $this->clickhouse->execute(
            'INSERT INTO lead_conversion_stats
             SELECT
                organization_id,
                \'buyer\' AS party_role,
                buyer_id AS party_id,
                vertical,
                country,
                traffic_source,
                toDate(coalesce(sold_at, created_at)) AS day,
                countIf(status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')) AS sold,
                countIf(status = \'approved\') AS approved,
                countIf(status = \'rejected\') AS rejected,
                countIf(status = \'sold\') AS waiting,
                toDateTime64(:rebuilt_at, 6, \'UTC\') AS rebuilt_at
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND buyer_id != :zero
               AND status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')
             GROUP BY organization_id, buyer_id, vertical, country, traffic_source, day',
            [
                'organization_id' => $organizationId,
                'zero' => self::ZERO_UUID,
                'rebuilt_at' => $now,
            ],
        );

        $this->clickhouse->execute(
            'INSERT INTO lead_conversion_stats
             SELECT
                organization_id,
                \'partner\' AS party_role,
                seller_id AS party_id,
                vertical,
                country,
                traffic_source,
                toDate(coalesce(sold_at, created_at)) AS day,
                countIf(status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')) AS sold,
                countIf(status = \'approved\') AS approved,
                countIf(status = \'rejected\') AS rejected,
                countIf(status = \'sold\') AS waiting,
                toDateTime64(:rebuilt_at, 6, \'UTC\') AS rebuilt_at
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND seller_id IS NOT NULL
               AND status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')
             GROUP BY organization_id, seller_id, vertical, country, traffic_source, day',
            [
                'organization_id' => $organizationId,
                'rebuilt_at' => $now,
            ],
        );
    }

    public function key(string $partyId, string $vertical, string $country, string $trafficSource): string
    {
        return $partyId . '|' . $vertical . '|' . $country . '|' . $trafficSource;
    }

    private function segment(
        string $partyColumn,
        string $organizationId,
        string $partyId,
        string $vertical,
        string $country,
        string $trafficSource,
    ): ConversionStats {
        $rows = $this->clickhouse->query(
            'SELECT
                countIf(status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')) AS sold,
                countIf(status = \'approved\') AS approved,
                countIf(status = \'rejected\') AS rejected,
                countIf(status = \'sold\') AS waiting
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND is_test = 0
               AND ' . $partyColumn . ' = :party_id
               AND vertical = :vertical
               AND country = :country
               AND traffic_source = :traffic_source
               AND status IN (\'sold\', \'delivered\', \'approved\', \'rejected\')',
            [
                'organization_id' => $organizationId,
                'party_id' => $partyId,
                'vertical' => $vertical,
                'country' => $country,
                'traffic_source' => $trafficSource,
            ],
        )->rows();

        $row = $rows[0] ?? null;
        if ($row === null) {
            return ConversionStats::empty();
        }

        return new ConversionStats(
            (int) ($row['sold'] ?? 0),
            (int) ($row['approved'] ?? 0),
            (int) ($row['rejected'] ?? 0),
            (int) ($row['waiting'] ?? 0),
        );
    }
}
