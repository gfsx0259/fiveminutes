<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Lead\LeadRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * Admin stock overview: one ClickHouse matrix, then PHP pivots into lots.
 */
final readonly class AdminStockBoard
{
    public const int LEAVING_WINDOW_MINUTES = 360;

    public function __construct(
        private LeadRepository $leads,
        private PresetRepository $presets,
        private OrganizationShelfAge $shelfAge,
        private UserRepository $users,
        private StockLotSaleRepository $lotSales,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return array{
     *   shelfAgePolicy: array<string, mixed>,
     *   leavingWindowMinutes: int,
     *   lots: list<array<string, mixed>>
     * }
     */
    public function overview(User $admin): array
    {
        if ($admin->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can browse admin stock');
        }

        $organizationId = $admin->getOrganizationId();
        $policy = $this->shelfAge->forOrganization($organizationId);
        $query = new ShelfAgePolicyQuery($policy);
        $segments = $query->adminSegments(self::LEAVING_WINDOW_MINUTES);
        $matrix = $this->leads->adminStockMatrix(
            $organizationId,
            $policy,
            self::LEAVING_WINDOW_MINUTES,
        );
        $soldByKey = [];
        foreach ($this->leads->adminSoldFromStockMatrix($organizationId, $policy) as $row) {
            $key = StockLotKey::of(
                $row['buyer_id'],
                $row['country'],
                $row['vertical'],
                $row['traffic_source'],
            );
            $soldByKey[$key] = ($soldByKey[$key] ?? 0) + $row['sold'];
        }
        $onSaleByKey = $this->lotSales->onSaleByLotKey($organizationId);
        $presetByKey = $this->presetIndex($organizationId);
        $buyers = $this->buyerEmails($organizationId);

        /** @var array<string, array<string, mixed>> $lots */
        $lots = [];
        foreach ($matrix as $row) {
            if ($row['leads'] < 1) {
                continue;
            }
            $key = StockLotKey::of(
                $row['buyer_id'],
                $row['country'],
                $row['vertical'],
                $row['traffic_source'],
            );
            if (!isset($lots[$key])) {
                $preset = $presetByKey[$this->presetKey(
                    $row['country'],
                    $row['vertical'],
                    $row['traffic_source'],
                )] ?? null;
                $base = $preset?->getBasePriceCents() ?? 0;
                $model = $preset?->getPaymentModel() ?? 'CPL';
                $bucketCounts = [];
                foreach ($segments as $segment) {
                    $bucketCounts[$segment['id']] = 0;
                }
                $lots[$key] = [
                    'id' => $key,
                    'buyerId' => $row['buyer_id'],
                    'buyerEmail' => $buyers[$row['buyer_id']] ?? $row['buyer_id'],
                    'country' => strtoupper($row['country']),
                    'vertical' => $row['vertical'],
                    'trafficSource' => $row['traffic_source'],
                    'paymentModel' => strtoupper((string) $model),
                    'basePriceCents' => $base,
                    'onSale' => $onSaleByKey[$key] ?? true,
                    'soldFromStock' => $soldByKey[$key] ?? 0,
                    'buckets' => $bucketCounts,
                ];
            }
            $bucket = $row['age_bucket'];
            if (!array_key_exists($bucket, $lots[$key]['buckets'])) {
                $lots[$key]['buckets'][$bucket] = 0;
            }
            $lots[$key]['buckets'][$bucket] += $row['leads'];
        }

        $out = [];
        foreach ($lots as $lot) {
            $slices = [];
            $count = 0;
            $valueCents = 0;
            $leaving = 0;
            $leavingValueCents = 0;
            $live = 0;
            foreach ($segments as $segment) {
                $id = $segment['id'];
                $n = (int) ($lot['buckets'][$id] ?? 0);
                $zone = $id === 'leaving'
                    ? $this->zoneAt($policy, $segment['startMinutes'])
                    : ($policy->zoneById($id) ?? $this->zoneAt($policy, $segment['startMinutes']));
                $discount = $zone->discountPercent;
                $onShelf = $zone->sellableOnShelf;
                $price = (int) round(($lot['basePriceCents'] * (100 - $discount)) / 100);
                $sliceValue = $onShelf ? $n * $price : 0;
                $slices[] = [
                    'id' => $id,
                    'count' => $n,
                    'discountPercent' => $discount,
                    'onShelf' => $onShelf,
                    'priceCents' => $price,
                    'valueCents' => $sliceValue,
                ];
                $count += $n;
                $valueCents += $sliceValue;
                if ($id === 'leaving') {
                    $leaving = $n;
                    $leavingValueCents = $sliceValue;
                }
                if (!$onShelf) {
                    $live += $n;
                }
            }
            unset($lot['buckets']);
            $out[] = [
                ...$lot,
                'count' => $count,
                'leaving' => $leaving,
                'live' => $live,
                'valueCents' => $valueCents,
                'leavingValueCents' => $leavingValueCents,
                'slices' => $slices,
            ];
        }

        usort(
            $out,
            static fn (array $left, array $right): int => $right['valueCents'] <=> $left['valueCents']
                ?: $right['count'] <=> $left['count']
                ?: ($left['id'] <=> $right['id']),
        );

        return [
            'shelfAgePolicy' => $policy->toArray(),
            'leavingWindowMinutes' => self::LEAVING_WINDOW_MINUTES,
            'lots' => $out,
        ];
    }

    /**
     * @param list<string> $lotIds
     */
    public function setSale(User $admin, array $lotIds, bool $onSale): int
    {
        if ($admin->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can change stock sale flags');
        }
        $organizationId = $admin->getOrganizationId();
        $changed = 0;
        foreach ($this->uniqueLotIds($lotIds) as $lotId) {
            $key = StockLotKey::parse($lotId);
            $row = $this->lotSales->findLot(
                $organizationId,
                $key->buyerId,
                $key->country,
                $key->vertical,
                $key->trafficSource,
            );
            if ($row === null) {
                if ($onSale) {
                    continue;
                }
                $row = new StockLotSale(
                    $this->uuids->uuid4()->toString(),
                    $organizationId,
                    $key->buyerId,
                    $key->country,
                    $key->vertical,
                    $key->trafficSource,
                    false,
                    $this->clock->now(),
                );
                $this->entityManager->persist($row);
                $changed += 1;
                continue;
            }
            if ($row->isOnSale() === $onSale) {
                continue;
            }
            $row->setOnSale($onSale, $this->clock);
            $this->entityManager->persist($row);
            $changed += 1;
        }
        if ($changed > 0) {
            $this->entityManager->run();
        }

        return $changed;
    }

    /**
     * @param list<string> $lotIds
     * @return array{removed: int}
     */
    public function removeOld(User $admin, array $lotIds, int $olderThanHours): array
    {
        if ($admin->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can remove old stock');
        }
        $policy = $this->shelfAge->forOrganization($admin->getOrganizationId());
        $maxHours = max(1, intdiv($policy->horizonMinutes, 60) - 1);
        if ($olderThanHours < 1 || $olderThanHours > $maxHours) {
            throw new InvalidArgumentException('olderThanHours must be from 1 to ' . $maxHours);
        }
        $olderThanMinutes = $olderThanHours * 60;
        $organizationId = $admin->getOrganizationId();
        $removed = 0;
        foreach ($this->uniqueLotIds($lotIds) as $lotId) {
            $key = StockLotKey::parse($lotId);
            $removed += $this->leads->removeInStockOlderThan(
                $organizationId,
                $key->buyerId,
                $key->country,
                $key->vertical,
                $key->trafficSource,
                $olderThanMinutes,
            );
        }

        return ['removed' => $removed];
    }

    /**
     * @return array<string, Preset>
     */
    private function presetIndex(string $organizationId): array
    {
        $index = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            if (!$preset instanceof Preset) {
                continue;
            }
            $key = $this->presetKey(
                $preset->getCountry(),
                $preset->getVertical(),
                $preset->getTrafficSource(),
            );
            $current = $index[$key] ?? null;
            if ($current === null || $preset->getBasePriceCents() > $current->getBasePriceCents()) {
                $index[$key] = $preset;
            }
        }

        return $index;
    }

    /**
     * @return array<string, string>
     */
    private function buyerEmails(string $organizationId): array
    {
        $emails = [];
        foreach ($this->users->findByOrganization($organizationId) as $user) {
            if (!$user instanceof User || $user->getRole() !== UserRole::Buyer) {
                continue;
            }
            $emails[$user->getId()] = $user->getEmail();
        }

        return $emails;
    }

    private function presetKey(string $country, string $vertical, string $traffic): string
    {
        return strtolower(trim($country) . '|' . trim($vertical) . '|' . trim($traffic));
    }

    private function zoneAt(ShelfAgePolicy $policy, int $minutes): ShelfAgeZone
    {
        foreach ($policy->zones as $zone) {
            if ($minutes >= $zone->startMinutes
                && ($zone->endMinutes === null || $minutes < $zone->endMinutes)
            ) {
                return $zone;
            }
        }

        return $policy->zones[array_key_last($policy->zones)];
    }

    /**
     * @param list<mixed> $lotIds
     * @return list<string>
     */
    private function uniqueLotIds(array $lotIds): array
    {
        $out = [];
        foreach ($lotIds as $lotId) {
            if (!is_string($lotId)) {
                continue;
            }
            $lotId = strtolower(trim($lotId));
            if ($lotId === '') {
                continue;
            }
            $out[$lotId] = $lotId;
        }
        if ($out === []) {
            throw new InvalidArgumentException('lotIds is required');
        }

        return array_values($out);
    }
}
