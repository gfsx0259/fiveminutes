<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Market\Preset;
use App\Context\Market\Vertical;
use App\Context\Market\PresetMatch;
use App\Context\Market\ShelfAgePolicy;
use App\Context\Market\ShelfAgePolicyQuery;
use App\Context\Market\ShelfAgeZone;
use App\Context\Market\StockHiddenLotRepository;
use App\Context\Market\StockPickPreference;
use App\Value\AgeBracket;
use App\Value\MetaMap;
use InvalidArgumentException;
use ValueError;
use Beeterty\ClickHouse\Client;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class LeadRepository
{
    private const int UUID_BATCH = 1000;

    private const array LIST_STATUSES = [
        'new' => ['new'],
        'in_stock' => ['in_stock'],
        'sold' => ['sold', 'delivered', 'approved', 'rejected'],
        'expired' => ['expired', 'removed'],
    ];

    private const array LIST_SORT = [
        'vertical' => 'vertical',
        'country' => 'country',
        'trafficSource' => 'traffic_source',
        'firstName' => 'first_name',
        'lastName' => 'last_name',
        'phone' => 'phone',
        'email' => 'email',
        'ip' => 'ip',
        'buyerEmail' => 'buyer_id',
        'sellerEmail' => 'seller_id',
        'status' => 'status',
        'clientStatus' => 'client_status',
        'clientDeposit' => 'client_deposit',
        'partnerDelivery' => 'is_delivered',
    ];

    private const string SELECT_COLUMNS = 'uuid, organization_id, buyer_id, seller_id, ifNull(order_id, acceptance_id) AS order_id,
                    email, phone, first_name, last_name, country, traffic_source, age, gender,
                    ip, vertical, aff_sub, meta, uniq_id, status, price_cents, created_at, updated_at, sold_at,
                    is_delivered, delivery_error, client_status, client_deposit, client_rejected, preset_id, is_test, team_id';

    public function __construct(
        private Client $clickhouse,
        private StockHiddenLotRepository $hiddenLots,
    ) {}

    public function add(Lead $lead): void
    {
        $this->clickhouse->insert('leads', [[
            'uuid' => $lead->getUuid(),
            'organization_id' => $lead->getOrganizationId(),
            'buyer_id' => $lead->getBuyerId(),
            'seller_id' => $lead->getSellerId(),
            'order_id' => $lead->getOrderId(),
            'email' => $lead->getEmail(),
            'phone' => $lead->getPhone(),
            'first_name' => $lead->getFirstName(),
            'last_name' => $lead->getLastName(),
            'country' => $lead->getCountry(),
            'traffic_source' => $lead->getTrafficSource(),
            'age' => $lead->getAge(),
            'gender' => $lead->getGender(),
            'ip' => $lead->getIp(),
            'vertical' => $lead->getVertical(),
            'meta' => $lead->metaToken(),
            'preset_id' => $lead->getPresetId(),
            'uniq_id' => $lead->getUniqId(),
            'status' => $lead->getStatus()->value,
            'price_cents' => $lead->getPriceCents(),
            'created_at' => $this->format($lead->getCreatedAt()),
            'updated_at' => $this->format($lead->getUpdatedAt()),
            'sold_at' => $lead->getSoldAt() === null ? null : $this->format($lead->getSoldAt()),
            'is_delivered' => $lead->isDelivered() ? 1 : 0,
            'delivery_error' => $lead->hasDeliveryError() ? 1 : 0,
            'client_status' => $lead->getClientStatus(),
            'client_deposit' => $lead->hasClientDeposit() ? 1 : 0,
            'client_rejected' => $lead->isClientRejected() ? 1 : 0,
            'is_test' => $lead->isTest() ? 1 : 0,
            'team_id' => $lead->getTeamId(),
        ]]);
    }

    /**
     * @return Collection<int, Lead>
     */
    public function findMined(string $organizationId, string $buyerId): Collection
    {
        return $this->select(
            'organization_id = :organization_id AND buyer_id = :buyer_id',
            ['organization_id' => $organizationId, 'buyer_id' => $buyerId],
        );
    }

    /**
     * @param list<string> $teamIds
     * @return Collection<int, Lead>
     */
    public function findMinedInTeams(string $organizationId, string $buyerId, array $teamIds): Collection
    {
        if ($teamIds === []) {
            return new ArrayCollection([]);
        }

        return $this->select(
            'organization_id = :organization_id AND buyer_id = :buyer_id AND has(:team_ids, toString(team_id))',
            ['organization_id' => $organizationId, 'buyer_id' => $buyerId, 'team_ids' => $teamIds],
        );
    }

    /**
     * @return Collection<int, Lead>
     */
    public function findPurchased(string $organizationId, string $sellerId): Collection
    {
        return $this->select(
            'organization_id = :organization_id AND seller_id = :seller_id',
            ['organization_id' => $organizationId, 'seller_id' => $sellerId],
        );
    }

    /**
     * @param list<string> $orderIds
     * @return Collection<int, Lead>
     */
    public function findPurchasedInOrders(string $organizationId, string $sellerId, array $orderIds): Collection
    {
        if ($orderIds === []) {
            return new ArrayCollection([]);
        }

        return $this->select(
            'organization_id = :organization_id AND seller_id = :seller_id AND has(:order_ids, toString(order_id))',
            ['organization_id' => $organizationId, 'seller_id' => $sellerId, 'order_ids' => $orderIds],
        );
    }

    /**
     * @param array<string, string|list<string>> $parameters
     * @return Collection<int, Lead>
     */
    private function select(string $where, array $parameters): Collection
    {
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $where . '
             ORDER BY created_at DESC',
            $parameters,
        )->rows();

        return new ArrayCollection(array_map($this->lead(...), $rows));
    }

    /**
     * @return Collection<int, Lead>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->select(
            'organization_id = :organization_id',
            ['organization_id' => $organizationId],
        );
    }

    /**
     * @return Collection<int, Lead>
     */
    public function listPage(LeadScope $scope, LeadListQuery $query): Collection
    {
        if ($scope->isEmpty()) {
            return new ArrayCollection([]);
        }
        $parameters = [];
        $where = $this->listWhere($scope, $query, $parameters);
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $where . '
             ORDER BY ' . $this->listOrder($query) . '
             LIMIT ' . max(1, $query->limit) . ' OFFSET ' . max(0, $query->offset),
            $parameters,
        )->rows();

        return new ArrayCollection(array_map($this->lead(...), $rows));
    }

    public function listTotal(LeadScope $scope, LeadListQuery $query): int
    {
        if ($scope->isEmpty()) {
            return 0;
        }
        $parameters = [];
        $where = $this->listWhere($scope, $query, $parameters);
        $rows = $this->clickhouse->query(
            'SELECT count() AS total FROM leads FINAL WHERE ' . $where,
            $parameters,
        )->rows();

        return (int) ($rows[0]['total'] ?? 0);
    }

    /**
     * Uuid list for bulk actions under the same filters as the journal page.
     *
     * @return list<string>
     */
    public function listUuids(LeadScope $scope, LeadListQuery $query, int $limit): array
    {
        if ($scope->isEmpty()) {
            return [];
        }
        $limit = max(1, $limit);
        $parameters = [];
        $where = $this->listWhere($scope, $query, $parameters);
        $rows = $this->clickhouse->query(
            'SELECT toString(uuid) AS uuid
             FROM leads FINAL
             WHERE ' . $where . '
             ORDER BY ' . $this->listOrder($query) . '
             LIMIT ' . $limit,
            $parameters,
        )->rows();

        return array_values(array_map(static fn (array $row): string => (string) $row['uuid'], $rows));
    }

    /**
     * @param array<string, string|list<string>> $parameters
     */
    private function listWhere(LeadScope $scope, LeadListQuery $query, array &$parameters): string
    {
        $parameters['organization_id'] = $scope->organizationId;
        $where = ['organization_id = :organization_id'];
        if ($scope->buyerId !== null) {
            $where[] = 'buyer_id = :buyer_id';
            $parameters['buyer_id'] = $scope->buyerId;
        }
        if ($scope->sellerId !== null) {
            $where[] = 'seller_id = :seller_id';
            $parameters['seller_id'] = $scope->sellerId;
        }
        if ($scope->buyerIds !== null) {
            $where[] = 'has(:buyer_ids, toString(buyer_id))';
            $parameters['buyer_ids'] = $scope->buyerIds;
        }
        if ($scope->sellerIds !== null) {
            $where[] = 'has(:seller_ids, toString(seller_id))';
            $parameters['seller_ids'] = $scope->sellerIds;
        }
        if ($scope->excludeBuyerIds !== null && $scope->excludeBuyerIds !== []) {
            $where[] = 'NOT has(:exclude_buyer_ids, toString(buyer_id))';
            $parameters['exclude_buyer_ids'] = $scope->excludeBuyerIds;
        }
        if ($scope->excludeSellerIds !== null && $scope->excludeSellerIds !== []) {
            $where[] = 'NOT has(:exclude_seller_ids, toString(seller_id))';
            $parameters['exclude_seller_ids'] = $scope->excludeSellerIds;
        }
        if ($scope->teamIds !== null) {
            $where[] = 'has(:team_ids, toString(team_id))';
            $parameters['team_ids'] = $scope->teamIds;
        }
        if ($scope->orderIds !== null) {
            $where[] = 'has(:order_ids, toString(order_id))';
            $parameters['order_ids'] = $scope->orderIds;
        }
        if ($query->review) {
            $where[] = "status = 'in_stock' AND preset_id IS NULL";
        }
        if ($query->from !== null) {
            $where[] = "coalesce(sold_at, created_at) >= toDateTime64(:list_from, 6, 'UTC')";
            $parameters['list_from'] = $this->format($query->from);
        }
        if ($query->to !== null) {
            $where[] = "coalesce(sold_at, created_at) < toDateTime64(:list_to, 6, 'UTC')";
            $parameters['list_to'] = $this->format($query->to);
        }
        $lists = ['verticals_in' => ['vertical', $query->verticals], 'countries_in' => ['country', $query->countries], 'traffics_in' => ['traffic_source', $query->traffics]];
        foreach ($lists as $key => [$column, $values]) {
            if ($values !== []) {
                $where[] = 'has(:' . $key . ', ' . $column . ')';
                $parameters[$key] = $values;
            }
        }
        $statuses = [];
        foreach ($query->statuses as $status) {
            array_push($statuses, ...(self::LIST_STATUSES[$status] ?? []));
        }
        if ($query->statuses !== []) {
            $where[] = 'has(:statuses_in, status)';
            $parameters['statuses_in'] = $statuses === [] ? [''] : array_values(array_unique($statuses));
        }
        if ($query->deposit !== null) {
            $where[] = ($query->deposit ? '' : 'NOT ') . "(client_deposit = 1 OR status = 'approved')";
        }
        $lead = $this->term($query->leadId, 'ld-');
        if ($lead !== '') {
            $where[] = "(positionCaseInsensitive(toString(uuid), :lead_q) > 0 OR positionCaseInsensitive(replaceAll(toString(uuid), '-', ''), :lead_q) > 0)";
            $parameters['lead_q'] = $lead;
        }
        $order = $this->term($query->orderId, 'or-');
        if ($order !== '') {
            $where[] = "(positionCaseInsensitive(ifNull(toString(ifNull(order_id, acceptance_id)), ''), :order_q) > 0 OR positionCaseInsensitive(replaceAll(ifNull(toString(ifNull(order_id, acceptance_id)), ''), '-', ''), :order_q) > 0)";
            $parameters['order_q'] = $order;
        }
        $texts = ['phone_q' => ['phone', $query->phone], 'name_q' => ["concat(first_name, ' ', last_name)", $query->name], 'email_q' => ['email', $query->email], 'client_q' => ['client_status', $query->clientStatus]];
        foreach ($texts as $key => [$column, $value]) {
            $term = $this->term($value, '');
            if ($term !== '') {
                $where[] = 'positionCaseInsensitiveUTF8(' . $column . ', :' . $key . ') > 0';
                $parameters[$key] = $term;
            }
        }
        foreach ($query->search as $index => $clause) {
            $part = $this->searchClauseWhere($clause, $index, $parameters);
            if ($part !== null) {
                $where[] = $part;
            }
        }

        return implode(' AND ', $where);
    }

    /**
     * @param array<string, string|list<string>> $parameters
     */
    private function searchClauseWhere(LeadSearchClause $clause, int $index, array &$parameters): ?string
    {
        if (in_array($clause->field, ['partner', 'affiliate'], true)) {
            return null;
        }
        $column = match ($clause->field) {
            'phone' => 'phone',
            'email' => 'email',
            'first_name' => 'first_name',
            'last_name' => 'last_name',
            'name' => "concat(first_name, ' ', last_name)",
            'ip' => 'ip',
            'traffic_source' => 'traffic_source',
            'client_status' => 'client_status',
            default => null,
        };
        if ($column === null) {
            return null;
        }
        $key = 'search_' . $index;
        if ($clause->operator === 'contains') {
            $term = $this->term($clause->value, '');
            if ($term === '') {
                return null;
            }
            $parameters[$key] = $term;

            return 'positionCaseInsensitiveUTF8(' . $column . ', :' . $key . ') > 0';
        }
        if ($clause->operator === 'prefix') {
            $term = $this->term($clause->value, '');
            if ($term === '') {
                return null;
            }
            $parameters[$key] = $term;

            return 'startsWithUTF8(lowerUTF8(' . $column . '), lowerUTF8(:' . $key . '))';
        }
        $values = $clause->values();
        if ($values === []) {
            return null;
        }
        $parameters[$key] = array_map(strtolower(...), $values);
        $expr = 'has(:' . $key . ', lowerUTF8(toString(' . $column . ')))';

        return $clause->operator === 'not_in' ? 'NOT ' . $expr : $expr;
    }

    private function listOrder(LeadListQuery $query): string
    {
        $column = self::LIST_SORT[$query->sort] ?? null;
        if ($column === null) {
            return 'created_at DESC, uuid';
        }

        return $column . ($query->descending ? ' DESC' : ' ASC') . ', created_at DESC, uuid';
    }

    private function term(string $value, string $prefix): string
    {
        $term = trim(str_replace(':', '', $value));
        if ($prefix !== '' && str_starts_with(strtolower($term), $prefix)) {
            $term = substr($term, strlen($prefix));
        }

        return $term;
    }

    /**
     * Review queue: in stock, no preset, same vertical (and optional country / traffic).
     *
     * @return Collection<int, Lead>
     */
    public function findReviewUnmatched(
        string $organizationId,
        string $vertical,
        ?string $country = null,
        ?string $trafficSource = null,
    ): Collection {
        $sql = 'organization_id = :organization_id
               AND status = :status
               AND preset_id IS NULL
               AND ' . $this->verticalExpr() . ' = lower(:vertical)';
        $params = [
            'organization_id' => $organizationId,
            'status' => LeadStatus::InStock->value,
            'vertical' => $vertical,
        ];
        if ($country !== null && $country !== '') {
            $sql .= ' AND country = :country';
            $params['country'] = $country;
        }
        if ($trafficSource !== null && $trafficSource !== '') {
            $sql .= ' AND ' . $this->trafficClause();
            $params['traffic_source'] = $trafficSource;
        }

        return $this->select($sql, $params);
    }

    /**
     * Latest in-stock leads (for dev shelf-age backdating).
     *
     * @return list<Lead>
     */
    public function findLatestInStock(int $limit, ?string $organizationId = null, ?string $country = null): array
    {
        if ($limit < 1) {
            return [];
        }
        $sql = 'status = :status';
        $params = ['status' => LeadStatus::InStock->value];
        if ($organizationId !== null && $organizationId !== '') {
            $sql .= ' AND organization_id = :organization_id';
            $params['organization_id'] = $organizationId;
        }
        if ($country !== null && $country !== '') {
            $sql .= ' AND country = :country';
            $params['country'] = $country;
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $sql . '
             ORDER BY created_at DESC
             LIMIT ' . $limit,
            $params,
        )->rows();

        return array_map($this->lead(...), $rows);
    }

    public function latestStockAtForPreset(string $organizationId, Preset $preset): ?DateTimeImmutable
    {
        $stock = $this->stockMatch($organizationId, $preset);
        $rows = $this->clickhouse->query(
            'SELECT max(created_at) AS latest
             FROM leads FINAL
             WHERE ' . $stock['sql'],
            $stock['params'],
        )->rows();
        $latest = $rows[0]['latest'] ?? null;
        if ($latest === null || trim((string) $latest) === '') {
            return null;
        }

        $at = new DateTimeImmutable((string) $latest);
        if ((int) $at->format('Y') < 2000) {
            return null;
        }

        return $at;
    }

    public function countSellableInStockForPreset(
        string $organizationId,
        Preset $preset,
        ShelfAgePolicy $policy,
        ?string $leadGender = null,
    ): int {
        $stock = $this->sellableStockMatch($organizationId, $preset, $policy, $leadGender);
        $rows = $this->clickhouse->query(
            'SELECT count() AS available
             FROM leads FINAL
             WHERE ' . $stock['sql'],
            $stock['params'],
        )->rows();

        return (int) ($rows[0]['available'] ?? 0);
    }

    public function countLiveInStockForPreset(
        string $organizationId,
        Preset $preset,
        ShelfAgePolicy $policy,
        ?string $leadGender = null,
        array $excludeLeadUuids = [],
    ): int {
        $match = $this->liveStockMatch($organizationId, $preset, $policy, $leadGender, $excludeLeadUuids);
        $rows = $this->clickhouse->query(
            'SELECT count() AS live_count
             FROM leads FINAL
             WHERE ' . $match['sql'],
            $match['params'],
        )->rows();

        return (int) ($rows[0]['live_count'] ?? 0);
    }

    /**
     * @param list<string> $excludeLeadUuids
     * @return list<Lead>
     */
    public function findLiveInStockForPreset(
        string $organizationId,
        Preset $preset,
        ShelfAgePolicy $policy,
        int $limit,
        array $excludeLeadUuids = [],
        ?string $leadGender = null,
    ): array {
        if ($limit < 1) {
            return [];
        }
        $match = $this->liveStockMatch($organizationId, $preset, $policy, $leadGender, $excludeLeadUuids);
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $match['sql'] . '
             ORDER BY created_at ASC
             LIMIT ' . $limit,
            $match['params'],
        )->rows();

        return array_map($this->lead(...), $rows);
    }

    /**
     * One org-wide matrix for admin stock: lot key × age bucket → lead count.
     * Lot key = buyer × country × vertical × traffic. Age buckets follow
     * ShelfAgePolicyQuery::adminSegments (zones + leaving).
     *
     * @return list<array{
     *   buyer_id: string,
     *   country: string,
     *   vertical: string,
     *   traffic_source: string,
     *   age_bucket: string,
     *   leads: int
     * }>
     */
    public function adminStockMatrix(
        string $organizationId,
        ShelfAgePolicy $policy,
        int $leavingWindowMinutes = 360,
    ): array {
        $query = new ShelfAgePolicyQuery($policy);
        $bucket = $query->adminBucketExpression($leavingWindowMinutes);
        $vertical = $this->verticalExpr();
        $rows = $this->clickhouse->query(
            'SELECT
                toString(buyer_id) AS buyer_id,
                country,
                ' . $vertical . ' AS vertical,
                lower(traffic_source) AS traffic_source,
                ' . $bucket . ' AS age_bucket,
                count() AS leads
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND status = :status
               AND is_test = 0
               AND ' . $query->ageMinutesExpression() . ' < :horizon
             GROUP BY buyer_id, country, vertical, traffic_source, age_bucket
             ORDER BY country, vertical, traffic_source, buyer_id, age_bucket',
            [
                'organization_id' => $organizationId,
                'status' => LeadStatus::InStock->value,
                'horizon' => $policy->horizonMinutes,
            ],
        )->rows();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'buyer_id' => (string) ($row['buyer_id'] ?? ''),
                'country' => (string) ($row['country'] ?? ''),
                'vertical' => (string) ($row['vertical'] ?? ''),
                'traffic_source' => (string) ($row['traffic_source'] ?? ''),
                'age_bucket' => (string) ($row['age_bucket'] ?? ''),
                'leads' => (int) ($row['leads'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Sold counts for the same lot grain (buyer × country × vertical × traffic).
     * Separate from in_stock matrix — KPI for placements that left the shelf.
     *
     * @return list<array{
     *   buyer_id: string,
     *   country: string,
     *   vertical: string,
     *   traffic_source: string,
     *   sold: int
     * }>
     */
    public function adminSoldFromStockMatrix(string $organizationId, ShelfAgePolicy $policy): array
    {
        $liveEnd = $policy->liveZone()->endMinutes ?? 0;
        $vertical = $this->verticalExpr();
        $rows = $this->clickhouse->query(
            'SELECT
                toString(buyer_id) AS buyer_id,
                country,
                ' . $vertical . ' AS vertical,
                lower(traffic_source) AS traffic_source,
                count() AS sold
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND status = :status
               AND is_test = 0
               AND sold_at IS NOT NULL
               AND dateDiff(\'minute\', created_at, sold_at) >= :live_end
             GROUP BY buyer_id, country, vertical, traffic_source',
            [
                'organization_id' => $organizationId,
                'status' => LeadStatus::Sold->value,
                'live_end' => $liveEnd,
            ],
        )->rows();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'buyer_id' => (string) ($row['buyer_id'] ?? ''),
                'country' => (string) ($row['country'] ?? ''),
                'vertical' => (string) ($row['vertical'] ?? ''),
                'traffic_source' => (string) ($row['traffic_source'] ?? ''),
                'sold' => (int) ($row['sold'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Soft-expire every in_stock lead at or past the shelf horizon (status → expired).
     * ReplacingMergeTree keeps the row; stock queries only see status = in_stock.
     */
    public function expireInStockPastHorizon(string $organizationId, int $horizonMinutes): int
    {
        if ($horizonMinutes < 1) {
            throw new InvalidArgumentException('horizonMinutes must be at least 1');
        }
        $age = "dateDiff('minute', created_at, now())";
        $params = [
            'organization_id' => $organizationId,
            'status' => LeadStatus::InStock->value,
            'horizon' => $horizonMinutes,
            'expired_status' => LeadStatus::Expired->value,
        ];
        $where = 'organization_id = :organization_id
               AND status = :status
               AND is_test = 0
               AND ' . $age . ' >= :horizon';
        $rows = $this->clickhouse->query(
            'SELECT count() AS n FROM leads FINAL WHERE ' . $where,
            $params,
        )->rows();
        $count = (int) ($rows[0]['n'] ?? 0);
        if ($count < 1) {
            return 0;
        }
        $this->clickhouse->execute(
            'INSERT INTO leads (
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, status, price_cents, created_at, updated_at, sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            )
            SELECT
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, :expired_status, price_cents, created_at, now64(6, \'UTC\'), sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            FROM leads FINAL
            WHERE ' . $where,
            $params,
        );

        return $count;
    }

    /**
     * Which of the given UUIDs are still in_stock and at or past the shelf horizon.
     *
     * @param list<string> $uuids
     * @return list<string>
     */
    public function inStockUuidsPastHorizon(string $organizationId, array $uuids, int $horizonMinutes): array
    {
        if ($horizonMinutes < 1 || $uuids === []) {
            return [];
        }
        $ids = [];
        foreach ($uuids as $uuid) {
            if (!is_string($uuid)) {
                continue;
            }
            $uuid = strtolower(trim($uuid));
            if ($uuid !== '') {
                $ids[$uuid] = $uuid;
            }
        }
        $ids = array_values($ids);
        if ($ids === []) {
            return [];
        }
        $age = "dateDiff('minute', created_at, now())";
        $rows = $this->clickhouse->query(
            'SELECT toString(uuid) AS uuid
             FROM leads FINAL
             WHERE organization_id = :organization_id
               AND status = :status
               AND is_test = 0
               AND has(:uuids, toString(uuid))
               AND ' . $age . ' >= :horizon',
            [
                'organization_id' => $organizationId,
                'status' => LeadStatus::InStock->value,
                'uuids' => $ids,
                'horizon' => $horizonMinutes,
            ],
        )->rows();

        return array_values(array_map(static fn (array $row): string => (string) $row['uuid'], $rows));
    }

    /**
     * Soft-expire selected in_stock leads (status → expired).
     * ReplacingMergeTree keeps the row; stock queries only see status = in_stock.
     *
     * @param list<string> $uuids
     * @return int expired lead count
     */
    public function expireInStockByUuids(string $organizationId, array $uuids): int
    {
        $ids = [];
        foreach ($uuids as $uuid) {
            if (!is_string($uuid)) {
                continue;
            }
            $uuid = strtolower(trim($uuid));
            if ($uuid !== '') {
                $ids[$uuid] = $uuid;
            }
        }
        $ids = array_values($ids);
        if ($ids === []) {
            return 0;
        }
        $params = [
            'organization_id' => $organizationId,
            'uuids' => $ids,
            'status' => LeadStatus::InStock->value,
            'expired_status' => LeadStatus::Expired->value,
        ];
        $where = 'organization_id = :organization_id
               AND status = :status
               AND has(:uuids, toString(uuid))';
        $rows = $this->clickhouse->query(
            'SELECT count() AS n FROM leads FINAL WHERE ' . $where,
            $params,
        )->rows();
        $count = (int) ($rows[0]['n'] ?? 0);
        if ($count < 1) {
            return 0;
        }
        $this->clickhouse->execute(
            'INSERT INTO leads (
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, status, price_cents, created_at, updated_at, sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            )
            SELECT
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, :expired_status, price_cents, created_at, now64(6, \'UTC\'), sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            FROM leads FINAL
            WHERE ' . $where,
            $params,
        );

        return $count;
    }

    /**
     * Soft-expire in_stock leads for a lot older than the given age (status → expired).
     * ReplacingMergeTree keeps the row; stock queries only see status = in_stock.
     *
     * @param list<string> $trafficSources
     * @return int expired lead count
     */
    public function expireInStockOlderThan(
        string $organizationId,
        string $buyerId,
        string $country,
        string $vertical,
        array $trafficSources,
        int $olderThanMinutes,
    ): int {
        if ($olderThanMinutes < 1) {
            throw new InvalidArgumentException('olderThanMinutes must be at least 1');
        }
        $traffics = [];
        foreach ($trafficSources as $traffic) {
            if (!is_string($traffic)) {
                continue;
            }
            $traffic = strtolower(trim($traffic));
            if ($traffic !== '') {
                $traffics[$traffic] = $traffic;
            }
        }
        $traffics = array_values($traffics);
        if ($traffics === []) {
            return 0;
        }
        $age = "dateDiff('minute', created_at, now())";
        $verticalExpr = $this->verticalExpr();
        $params = [
            'organization_id' => $organizationId,
            'buyer_id' => $buyerId,
            'country' => strtoupper(trim($country)),
            'vertical' => strtolower(trim($vertical)),
            'traffic_sources' => $traffics,
            'status' => LeadStatus::InStock->value,
            'older_than' => $olderThanMinutes,
            'expired_status' => LeadStatus::Expired->value,
        ];
        $where = 'organization_id = :organization_id
               AND toString(buyer_id) = :buyer_id
               AND country = :country
               AND ' . $verticalExpr . ' = lower(:vertical)
               AND has(:traffic_sources, lower(traffic_source))
               AND status = :status
               AND is_test = 0
               AND ' . $age . ' >= :older_than';
        $rows = $this->clickhouse->query(
            'SELECT count() AS n FROM leads FINAL WHERE ' . $where,
            $params,
        )->rows();
        $count = (int) ($rows[0]['n'] ?? 0);
        if ($count < 1) {
            return 0;
        }
        $this->clickhouse->execute(
            'INSERT INTO leads (
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, status, price_cents, created_at, updated_at, sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            )
            SELECT
                uuid, organization_id, buyer_id, seller_id, order_id,
                email, phone, first_name, last_name, country, traffic_source, age, gender,
                ip, vertical, meta, uniq_id, :expired_status, price_cents, created_at, now64(6, \'UTC\'), sold_at,
                is_delivered, delivery_error, client_status, client_deposit, client_rejected,
                preset_id, is_test, team_id
            FROM leads FINAL
            WHERE ' . $where,
            $params,
        );

        return $count;
    }

    /**
     * Sellable shelf mix (live zone excluded).
     *
     * @return array{fresh: int, good: int, expired: int}
     */
    public function stockShelfMixForPreset(string $organizationId, Preset $preset, ShelfAgePolicy $policy): array
    {
        $stock = $this->sellableStockMatch($organizationId, $preset, $policy);
        $query = new ShelfAgePolicyQuery($policy);
        $parts = [];
        foreach ($policy->sellableZones() as $zone) {
            $alias = $zone->id;
            $parts[] = $query->countIfForZone($zone) . ' AS ' . $alias;
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . implode(', ', $parts) . '
             FROM leads FINAL
             WHERE ' . $stock['sql'],
            $stock['params'],
        )->rows();
        $row = $rows[0] ?? [];

        return [
            ShelfAgeZone::FRESH => (int) ($row[ShelfAgeZone::FRESH] ?? 0),
            ShelfAgeZone::GOOD => (int) ($row[ShelfAgeZone::GOOD] ?? 0),
            ShelfAgeZone::EXPIRED => (int) ($row[ShelfAgeZone::EXPIRED] ?? 0),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function countInStockByLeadGender(string $organizationId, Preset $preset): array
    {
        $stock = $this->stockMatch($organizationId, $preset);
        $rows = $this->clickhouse->query(
            'SELECT gender, count() AS available
             FROM leads FINAL
             WHERE ' . $stock['sql'] . '
             GROUP BY gender
             ORDER BY gender',
            $stock['params'],
        )->rows();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['gender']] = (int) ($row['available'] ?? 0);
        }

        return $counts;
    }

    /**
     * @return list<Lead>
     */
    public function findSellableStockForPreset(
        string $organizationId,
        Preset $preset,
        int $limit,
        ShelfAgePolicy $policy,
        ?string $leadGender = null,
        ?StockPickPreference $pick = null,
    ): array {
        if ($limit < 1) {
            return [];
        }

        $pick ??= StockPickPreference::default();
        $stock = $this->sellableStockMatch($organizationId, $preset, $policy, $leadGender, $pick);
        $order = (new ShelfAgePolicyQuery($policy))->pickOrderSql($pick);
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $stock['sql'] . '
             ORDER BY ' . $order . '
             LIMIT ' . $limit,
            $stock['params'],
        )->rows();

        return array_map($this->lead(...), $rows);
    }

    /**
     * The buyer's newest test lead, when one has arrived since the given moment.
     */
    public function findLatestTest(string $organizationId, string $buyerId, ?DateTimeInterface $since = null): ?Lead
    {
        $where = 'organization_id = :organization_id AND buyer_id = :buyer_id AND is_test = 1';
        $parameters = ['organization_id' => $organizationId, 'buyer_id' => $buyerId];
        if ($since !== null) {
            $where .= ' AND created_at >= :since';
            // Rows are written in the server zone, so the bound is compared in it as well.
            $parameters['since'] = $this->format(DateTimeImmutable::createFromInterface($since)->setTimezone(new DateTimeZone(date_default_timezone_get())));
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $where . '
             ORDER BY created_at DESC
             LIMIT 1',
            $parameters,
        )->rows();

        $row = $rows[0] ?? null;

        return $row === null ? null : $this->lead($row);
    }

    /**
     * @param list<string> $uuids
     * @return Collection<int, Lead>
     */
    public function findByUuids(array $uuids): Collection
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique($uuids)), self::UUID_BATCH) as $batch) {
            array_push($found, ...$this->select('has(:uuids, toString(uuid))', ['uuids' => $batch])->toArray());
        }

        return new ArrayCollection($found);
    }

    /**
     * @return Collection<int, Lead>
     */
    public function receivedSince(DateTimeInterface $since, ?Lead $after, int $limit): Collection
    {
        $where = 'is_test = 0 AND created_at >= :since';
        $parameters = ['since' => $this->format($since)];
        if ($after !== null) {
            $where .= ' AND (created_at, uuid) > (toDateTime64(:after_at, 6, \'UTC\'), toUUID(:after_uuid))';
            $parameters += ['after_at' => $this->format($after->getCreatedAt()), 'after_uuid' => $after->getUuid()];
        }
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE ' . $where . '
             ORDER BY created_at, uuid
             LIMIT ' . max(1, $limit),
            $parameters,
        )->rows();

        return new ArrayCollection(array_map($this->lead(...), $rows));
    }

    public function findByUuid(string $uuid): ?Lead
    {
        $rows = $this->clickhouse->query(
            'SELECT ' . self::SELECT_COLUMNS . '
             FROM leads FINAL
             WHERE uuid = :uuid',
            ['uuid' => $uuid],
        )->rows();

        $row = $rows[0] ?? null;

        return $row === null ? null : $this->lead($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function lead(array $row): Lead
    {
        $rawStatus = (string) $row['status'];

        return (new Lead(
            (string) $row['uuid'],
            (string) $row['organization_id'],
            (string) $row['buyer_id'],
            $this->nullable($row['seller_id'] ?? null),
            $this->nullable($row['order_id'] ?? null),
            (string) $row['email'],
            (string) $row['phone'],
            (string) $row['first_name'],
            (string) $row['last_name'],
            (string) $row['country'],
            (string) ($row['traffic_source'] ?? ''),
            (string) ($row['age'] ?? ''),
            (string) ($row['gender'] ?? ''),
            (string) $row['ip'],
            $this->verticalOf($row),
            (string) $row['uniq_id'],
            LeadStatus::fromStored($rawStatus),
            (int) $row['price_cents'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
            $this->instant($row['sold_at'] ?? null),
            $this->bool($row['is_delivered'] ?? 0) || $rawStatus === 'delivered',
            $this->bool($row['delivery_error'] ?? 0),
            (string) ($row['client_status'] ?? ''),
            $this->bool($row['client_deposit'] ?? 0) || $rawStatus === 'approved',
            $this->bool($row['client_rejected'] ?? 0) || $rawStatus === 'rejected',
        ))->withPreset($this->nullable($row['preset_id'] ?? null))->withMeta(MetaMap::from($row['meta'] ?? [])->pairs())->withTest($this->bool($row['is_test'] ?? 0))->withTeam($this->nullable($row['team_id'] ?? null));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function verticalOf(array $row): string
    {
        $vertical = strtolower(trim((string) ($row['vertical'] ?? '')));
        if ($vertical === '') {
            $vertical = strtolower(trim((string) ($row['aff_sub'] ?? '')));
            if (str_starts_with($vertical, 'aff-')) {
                $vertical = substr($vertical, 4);
            }
        }
        try {
            return Vertical::from($vertical)->value;
        } catch (ValueError) {
            return '';
        }
    }

    private function bool(mixed $value): bool
    {
        return (int) $value === 1;
    }

    private function instant(mixed $value): ?DateTimeImmutable
    {
        $value = $this->nullable($value);

        return $value === null ? null : new DateTimeImmutable($value);
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function format(DateTimeInterface $at): string
    {
        return $at->format('Y-m-d H:i:s.u');
    }

    /**
     * @return array{sql: string, params: array<string, string>}
     */
    private function genderClause(Preset $preset): array
    {
        if (PresetMatch::star($preset->getGender())) {
            return ['sql' => "gender = ''", 'params' => []];
        }

        return ['sql' => 'gender = :gender', 'params' => ['gender' => $preset->getGender()]];
    }

    private function trafficClause(): string
    {
        return 'lower(traffic_source) = lower(:traffic_source)';
    }

    private function verticalExpr(): string
    {
        return "lower(if(vertical != '', vertical, if(startsWith(lower(aff_sub), 'aff-'), substring(aff_sub, 5), if(lower(aff_sub) IN ('gambling', 'betting', 'crypto', 'forex', 'dating', 'nutra', 'finance', 'other'), aff_sub, ''))))";
    }

    /**
     * @return array{sql: string, params: array<string, int|string|list<string>>}
     */
    private function stockMatch(string $organizationId, Preset $preset, ?string $leadGender = null): array
    {
        $age = $this->ageClause($preset);
        $gender = $this->genderClause($preset);
        $sql = 'organization_id = :organization_id
               AND status = :status
               AND is_test = 0
               AND country = :country
               AND ' . $this->verticalExpr() . ' = lower(:vertical)
               AND ' . $this->trafficClause() . '
               AND ' . $age['sql'] . '
               AND ' . $gender['sql'] . '
               AND (preset_id = :preset_id OR preset_id IS NULL)';
        $params = [
            'organization_id' => $organizationId,
            'status' => LeadStatus::InStock->value,
            'country' => $preset->getCountry(),
            'vertical' => $preset->getVertical(),
            'traffic_source' => $preset->getTrafficSource(),
            'preset_id' => $preset->getId(),
            ...$age['params'],
            ...$gender['params'],
        ];
        if ($leadGender !== null) {
            $sql .= ' AND gender = :lead_gender';
            $params['lead_gender'] = $leadGender;
        }
        $hidden = $this->hiddenLots->hiddenBuyerIds(
            $organizationId,
            $preset->getCountry(),
            $preset->getVertical(),
            $preset->getPaymentModel(),
        );
        if ($hidden !== []) {
            $sql .= ' AND NOT has(:hidden_buyers, toString(buyer_id))';
            $params['hidden_buyers'] = $hidden;
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * @return array{sql: string, params: array<string, int|string|list<string>>}
     */
    private function sellableStockMatch(
        string $organizationId,
        Preset $preset,
        ShelfAgePolicy $policy,
        ?string $leadGender = null,
        ?StockPickPreference $pick = null,
    ): array {
        $pick ??= StockPickPreference::default();
        $stock = $this->stockMatch($organizationId, $preset, $leadGender);
        $query = new ShelfAgePolicyQuery($policy);
        $stock['sql'] .= ' AND ' . $query->sellableAgePredicate();
        if ($pick->zoneId !== null) {
            $zone = $policy->zoneById($pick->zoneId);
            if ($zone === null || !$zone->sellableOnShelf) {
                throw new InvalidArgumentException('Shelf zone is not available for stock');
            }
            $stock['sql'] .= ' AND ' . $query->zoneAgePredicate($zone);
        }

        return $stock;
    }

    /**
     * @param list<string> $excludeLeadUuids
     * @return array{sql: string, params: array<string, int|string|list<string>>}
     */
    private function liveStockMatch(
        string $organizationId,
        Preset $preset,
        ShelfAgePolicy $policy,
        ?string $leadGender,
        array $excludeLeadUuids,
    ): array {
        $live = $policy->liveZone();
        $age = (new ShelfAgePolicyQuery($policy))->ageMinutesExpression();
        $stock = $this->stockMatch($organizationId, $preset, $leadGender);
        $liveSql = $age . ' >= ' . $live->startMinutes;
        if ($live->endMinutes !== null) {
            $liveSql .= ' AND ' . $age . ' < ' . $live->endMinutes;
        }
        $stock['sql'] .= ' AND ' . $liveSql;
        if ($excludeLeadUuids !== []) {
            $parts = [];
            foreach (array_values($excludeLeadUuids) as $index => $uuid) {
                $key = 'exclude_uuid_' . $index;
                $stock['params'][$key] = $uuid;
                $parts[] = 'uuid != :' . $key;
            }
            $stock['sql'] .= ' AND ' . implode(' AND ', $parts);
        }

        return $stock;
    }

    /**
     * @return array{sql: string, params: array<string, int|string|list<string>>}
     */
    private function ageClause(Preset $preset): array
    {
        $bracket = trim($preset->getAge());
        if (PresetMatch::star($bracket)) {
            return ['sql' => "age = ''", 'params' => []];
        }
        $span = AgeBracket::span($bracket);
        if ($span === null) {
            return [
                'sql' => 'age = :preset_age',
                'params' => ['preset_age' => $bracket],
            ];
        }

        return [
            'sql' => '(age = :preset_age OR (match(age, \'^[0-9]+$\') AND toUInt16OrZero(age) >= :age_min AND toUInt16OrZero(age) <= :age_max))',
            'params' => [
                'preset_age' => $bracket,
                'age_min' => $span[0],
                'age_max' => $span[1],
            ],
        ];
    }

    /**
     * The newest lead and the countries of the leads of every account in the organization, in one grouped query.
     *
     * @return Collection<int, LeadFootprint>
     */
    public function footprints(string $organizationId, bool $asSeller): Collection
    {
        $column = $asSeller ? 'seller_id' : 'buyer_id';
        $rows = $this->clickhouse->query(
            'SELECT toString(' . $column . ') AS account_id, max(created_at) AS last_at, groupUniqArray(country) AS countries, groupUniqArray(traffic_source) AS sources
             FROM leads
             WHERE organization_id = :organization_id AND ' . $column . ' IS NOT NULL AND is_test = 0
             GROUP BY ' . $column,
            ['organization_id' => $organizationId],
        )->rows();

        return new ArrayCollection(array_map(
            static fn (array $row): LeadFootprint => new LeadFootprint(
                (string) $row['account_id'],
                new DateTimeImmutable((string) $row['last_at'], new DateTimeZone('UTC')),
                array_values(array_filter(array_map('strval', (array) $row['countries']), static fn (string $country): bool => $country !== '')),
                array_values(array_filter(array_map('strval', (array) $row['sources']), static fn (string $source): bool => $source !== '')),
            ),
            $rows,
        ));
    }
}
