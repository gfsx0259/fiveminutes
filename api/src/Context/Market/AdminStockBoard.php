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
 * Admin stock overview: one ClickHouse matrix (by traffic), then PHP pivots into
 * lots by payment_model (highest-price preset per traffic owns the shelf counts).
 */
final readonly class AdminStockBoard
{
    public const int LEAVING_WINDOW_MINUTES = 360;

    public function __construct(
        private LeadRepository $leads,
        private PresetRepository $presets,
        private OrganizationShelfAge $shelfAge,
        private UserRepository $users,
        private StockHiddenLotRepository $hiddenLots,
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
        $presetByTraffic = $this->presetByTraffic($organizationId);
        $matrix = $this->leads->adminStockMatrix(
            $organizationId,
            $policy,
            self::LEAVING_WINDOW_MINUTES,
        );
        $soldByKey = [];
        foreach ($this->leads->adminSoldFromStockMatrix($organizationId, $policy) as $row) {
            $paymentModel = $this->paymentModelForTraffic(
                $presetByTraffic,
                $row['country'],
                $row['vertical'],
                $row['traffic_source'],
            );
            if ($paymentModel === null) {
                continue;
            }
            $key = StockLotKey::of(
                $row['buyer_id'],
                $row['country'],
                $row['vertical'],
                $paymentModel,
            );
            $soldByKey[$key] = ($soldByKey[$key] ?? 0) + $row['sold'];
        }
        $hiddenByKey = $this->hiddenLots->hiddenLotKeys($organizationId);
        $buyers = $this->buyerEmails($organizationId);

        /** @var array<string, array<string, mixed>> $lots */
        $lots = [];
        foreach ($matrix as $row) {
            if ($row['leads'] < 1) {
                continue;
            }
            $preset = $presetByTraffic[$this->trafficKey(
                $row['country'],
                $row['vertical'],
                $row['traffic_source'],
            )] ?? null;
            if ($preset === null) {
                continue;
            }
            $paymentModel = strtolower($preset->getPaymentModel());
            $key = StockLotKey::of(
                $row['buyer_id'],
                $row['country'],
                $row['vertical'],
                $paymentModel,
            );
            if (!isset($lots[$key])) {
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
                    'paymentModel' => strtoupper($paymentModel),
                    'basePriceCents' => $preset->getBasePriceCents(),
                    'onSale' => !isset($hiddenByKey[$key]),
                    'soldFromStock' => $soldByKey[$key] ?? 0,
                    'buckets' => $bucketCounts,
                ];
            } elseif ($preset->getBasePriceCents() > $lots[$key]['basePriceCents']) {
                $lots[$key]['basePriceCents'] = $preset->getBasePriceCents();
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
     * Hide (onSale=false) inserts a row; unhide (onSale=true) deletes it.
     *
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
            $row = $this->hiddenLots->findLot(
                $organizationId,
                $key->buyerId,
                $key->country,
                $key->vertical,
                $key->paymentModel,
            );
            if ($onSale) {
                if ($row === null) {
                    continue;
                }
                $this->entityManager->delete($row);
                $changed += 1;
                continue;
            }
            if ($row !== null) {
                continue;
            }
            $this->entityManager->persist(new StockHiddenLot(
                $this->uuids->uuid4()->toString(),
                $organizationId,
                $key->buyerId,
                $key->country,
                $key->vertical,
                $key->paymentModel,
                $this->clock->now(),
            ));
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
        $trafficsByModel = $this->trafficsByPaymentModel($organizationId);
        $removed = 0;
        foreach ($this->uniqueLotIds($lotIds) as $lotId) {
            $key = StockLotKey::parse($lotId);
            $traffics = $trafficsByModel[$this->modelKey(
                $key->country,
                $key->vertical,
                $key->paymentModel,
            )] ?? [];
            if ($traffics === []) {
                continue;
            }
            $removed += $this->leads->expireInStockOlderThan(
                $organizationId,
                $key->buyerId,
                $key->country,
                $key->vertical,
                $traffics,
                $olderThanMinutes,
            );
        }

        return ['removed' => $removed];
    }

    /**
     * Highest-price preset per country|vertical|traffic (owns shelf attribution).
     *
     * @return array<string, Preset>
     */
    private function presetByTraffic(string $organizationId): array
    {
        $index = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            if (!$preset instanceof Preset) {
                continue;
            }
            $key = $this->trafficKey(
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
     * @return array<string, list<string>> country|vertical|payment_model => traffic sources
     */
    private function trafficsByPaymentModel(string $organizationId): array
    {
        $out = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            if (!$preset instanceof Preset) {
                continue;
            }
            $key = $this->modelKey(
                $preset->getCountry(),
                $preset->getVertical(),
                $preset->getPaymentModel(),
            );
            $traffic = strtolower(trim($preset->getTrafficSource()));
            if ($traffic === '') {
                continue;
            }
            $out[$key] ??= [];
            if (!in_array($traffic, $out[$key], true)) {
                $out[$key][] = $traffic;
            }
        }

        return $out;
    }

    /**
     * @param array<string, Preset> $presetByTraffic
     */
    private function paymentModelForTraffic(
        array $presetByTraffic,
        string $country,
        string $vertical,
        string $traffic,
    ): ?string {
        $preset = $presetByTraffic[$this->trafficKey($country, $vertical, $traffic)] ?? null;

        return $preset === null ? null : strtolower($preset->getPaymentModel());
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

    private function trafficKey(string $country, string $vertical, string $traffic): string
    {
        return strtolower(trim($country) . '|' . trim($vertical) . '|' . trim($traffic));
    }

    private function modelKey(string $country, string $vertical, string $paymentModel): string
    {
        return strtolower(trim($country) . '|' . trim($vertical) . '|' . trim($paymentModel));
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
