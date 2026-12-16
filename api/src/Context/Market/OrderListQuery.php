<?php

declare(strict_types=1);

namespace App\Context\Market;

/**
 * Filters for the orders table. Absent query means the caller still wants every order.
 */
final readonly class OrderListQuery
{
    /**
     * @param list<string> $geos
     * @param list<string> $verticals
     * @param list<string> $traffics
     */
    public function __construct(
        public ?string $from,
        public ?string $to,
        public string $scope,
        public bool $upcoming,
        public ?string $partnerId,
        public ?string $paymentModel,
        public ?bool $stock,
        public array $geos,
        public array $verticals,
        public array $traffics,
        public string $idQuery,
        public int $page,
        public int $perPage,
        public bool $paged,
    ) {}

    /**
     * @param array<string, mixed> $query
     */
    public static function fromParams(array $query): ?self
    {
        $keys = ['from', 'to', 'scope', 'upcoming', 'partner', 'payment', 'stock', 'geo', 'vertical', 'traffic', 'q', 'page', 'perPage'];
        $present = false;
        foreach ($keys as $key) {
            if (isset($query[$key]) && $query[$key] !== '') {
                $present = true;
                break;
            }
        }
        if (!$present) {
            return null;
        }

        $from = self::day($query['from'] ?? null);
        $to = self::day($query['to'] ?? null);
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $scope = $query['scope'] ?? 'all';
        if (!is_string($scope) || !in_array($scope, ['active', 'past', 'all'], true)) {
            $scope = 'all';
        }
        $payment = is_string($query['payment'] ?? null) ? strtolower(trim($query['payment'])) : '';
        if (!in_array($payment, ['cpl', 'cpa'], true)) {
            $payment = '';
        }
        $stock = $query['stock'] ?? null;
        $stockFlag = $stock === '1' || $stock === 'true' ? true : ($stock === '0' || $stock === 'false' ? false : null);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['perPage'] ?? 0);
        $paged = $perPage > 0;
        if ($paged) {
            $perPage = min(500, max(1, $perPage));
        }

        return new self(
            from: $from,
            to: $to,
            scope: $scope,
            upcoming: ($query['upcoming'] ?? '') === '1' && $to !== null,
            partnerId: self::uuid($query['partner'] ?? null),
            paymentModel: $payment === '' ? null : $payment,
            stock: $stockFlag,
            geos: self::list($query['geo'] ?? null),
            verticals: self::list($query['vertical'] ?? null),
            traffics: self::list($query['traffic'] ?? null),
            idQuery: is_string($query['q'] ?? null) ? trim($query['q']) : '',
            page: $page,
            perPage: $paged ? $perPage : 0,
            paged: $paged,
        );
    }

    private static function day(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }

    private static function uuid(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^[0-9a-f-]{36}$/i', $value)) {
            return null;
        }

        return strtolower($value);
    }

    /**
     * @return list<string>
     */
    private static function list(mixed $value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $items = [];
        foreach (explode(',', $value) as $item) {
            $item = trim($item);
            if ($item !== '' && strlen($item) <= 64) {
                $items[] = $item;
            }
        }

        return array_values(array_unique($items));
    }
}
