<?php

declare(strict_types=1);

namespace App\Context\Market;

use Cycle\Database\DatabaseProviderInterface;
use DateInterval;
use DateTimeImmutable;

/**
 * One SQL page of orders. The cabinet used to load the whole table and filter in the browser.
 */
final readonly class OrderIndex
{
    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @param list<string>|null $onlyIds null means every order of the organization (or partner)
     * @return array{ids: list<string>, total: int, partnerIds: list<string>}
     */
    public function page(string $organizationId, ?string $partnerId, ?array $onlyIds, OrderListQuery $query): array
    {
        if ($onlyIds === []) {
            return ['ids' => [], 'total' => 0, 'partnerIds' => []];
        }

        [$where, $params] = $this->where($organizationId, $partnerId, $onlyIds, $query, false);
        [$partnerWhere, $partnerParams] = $this->where($organizationId, $partnerId, $onlyIds, $query, true);
        $database = $this->db->database();
        $total = (int) ($database->query(
            'SELECT count(*)::int AS total FROM orders WHERE ' . $where,
            $params,
        )->fetch()['total'] ?? 0);

        $sql = 'SELECT id::text AS id FROM orders WHERE ' . $where . ' ORDER BY created_at DESC';
        if ($query->paged) {
            $sql .= ' LIMIT ' . $query->perPage . ' OFFSET ' . (($query->page - 1) * $query->perPage);
        } else {
            $sql .= ' LIMIT 2000';
        }
        $idRows = $database->query($sql, $params)->fetchAll();
        $partnerRows = $database->query(
            'SELECT DISTINCT partner_id::text AS id FROM orders WHERE ' . $partnerWhere,
            $partnerParams,
        )->fetchAll();

        return [
            'ids' => array_map(static fn (array $row): string => (string) $row['id'], $idRows),
            'total' => $total,
            'partnerIds' => array_map(static fn (array $row): string => (string) $row['id'], $partnerRows),
        ];
    }

    /**
     * @param list<string>|null $onlyIds
     * @return array{0: string, 1: list<mixed>}
     */
    private function where(
        string $organizationId,
        ?string $partnerId,
        ?array $onlyIds,
        OrderListQuery $query,
        bool $skipPartnerFilter,
    ): array {
        $parts = ['organization_id = ?'];
        $params = [$organizationId];
        if ($partnerId !== null) {
            $parts[] = 'partner_id = ?';
            $params[] = $partnerId;
        }
        if ($onlyIds !== null) {
            $parts[] = 'id IN (' . implode(',', array_fill(0, count($onlyIds), '?')) . ')';
            array_push($params, ...$onlyIds);
        }
        if (!$skipPartnerFilter && $query->partnerId !== null) {
            $parts[] = 'partner_id = ?';
            $params[] = $query->partnerId;
        }
        if ($query->scope === 'active') {
            $parts[] = "status <> 'finished'";
        } elseif ($query->scope === 'past') {
            $parts[] = "status = 'finished'";
        }
        if ($query->paymentModel !== null) {
            $parts[] = 'payment_model = ?';
            $params[] = $query->paymentModel;
        }
        if ($query->stock !== null) {
            $parts[] = $query->stock ? 'stock = true' : 'stock = false';
        }
        if ($query->geos !== []) {
            $parts[] = 'geo IN (' . implode(',', array_fill(0, count($query->geos), '?')) . ')';
            array_push($params, ...array_map('strtoupper', $query->geos));
        }
        if ($query->verticals !== [] || $query->traffics !== []) {
            $sub = ['organization_id = ?'];
            $subParams = [$organizationId];
            if ($query->verticals !== []) {
                $sub[] = 'vertical IN (' . implode(',', array_fill(0, count($query->verticals), '?')) . ')';
                array_push($subParams, ...$query->verticals);
            }
            if ($query->traffics !== []) {
                $sub[] = 'traffic_source IN (' . implode(',', array_fill(0, count($query->traffics), '?')) . ')';
                array_push($subParams, ...$query->traffics);
            }
            $parts[] = 'preset_id IN (SELECT id FROM presets WHERE ' . implode(' AND ', $sub) . ')';
            array_push($params, ...$subParams);
        }
        $compact = $this->idNeedle($query->idQuery);
        if ($compact !== '') {
            $parts[] = "replace(id::text, '-', '') ILIKE ?";
            $params[] = '%' . $compact . '%';
        }
        if ($query->from !== null || $query->to !== null) {
            $from = $query->from ?? '1970-01-01';
            $to = $query->to ?? '9999-12-31';
            $day = '((stock = false AND service_on >= ? AND service_on <= ?) OR (stock = true AND created_at >= ? AND created_at < ?))';
            $dayParams = [$from, $to, $from . ' 00:00:00', $this->nextDay($to)];
            if ($query->upcoming) {
                $day = '(' . $day . " OR (status <> 'finished' AND ((stock = false AND service_on > ?) OR (stock = true AND created_at >= ?))))";
                $dayParams[] = $query->to;
                $dayParams[] = $this->nextDay((string) $query->to);
            }
            $parts[] = $day;
            array_push($params, ...$dayParams);
        }

        return [implode(' AND ', $parts), $params];
    }

    private function idNeedle(string $query): string
    {
        $raw = strtolower(trim($query));
        if (str_starts_with($raw, 'or-')) {
            $raw = substr($raw, 3);
        }
        $compact = preg_replace('/[^a-f0-9]/', '', $raw) ?? '';

        return is_string($compact) ? $compact : '';
    }

    private function nextDay(string $day): string
    {
        return (new DateTimeImmutable($day))->add(new DateInterval('P1D'))->format('Y-m-d') . ' 00:00:00';
    }
}
