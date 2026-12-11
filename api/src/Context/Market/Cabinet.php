<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Company\CompanyRepository;
use App\Context\Team\AssetKind;
use App\Context\Team\TeamAssetRepository;
use App\Context\User\User;
use App\Context\Lead\ConversionStats;
use App\Context\Lead\ConversionStatsRepository;
use App\Context\Lead\LiveDayInjectStore;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Value\MetaMap;
use DomainException;

final readonly class Cabinet
{
    public function __construct(
        private PresetRepository $presets,
        private OrderRepository $orders,
        private OfferRepository $offers,
        private UserRepository $users,
        private OrganizationMarkup $markup,
        private OrderCost $orderCost,
        private LiveDayInjectStore $liveInject,
        private ConversionStatsRepository $conversionStats,
        private CapRiskScorer $capRisk,
        private Clock $clock,
        private CompanyRepository $companies,
        private TeamAssetRepository $assets,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function presets(User $user): array
    {
        $rows = [];
        foreach ($this->presets->findByOrganization($user->getOrganizationId()) as $preset) {
            if ($preset->isArchived() && $user->getRole() !== UserRole::Admin) {
                continue;
            }
            $rows[] = [
                'id' => $preset->getId(),
                'country' => $preset->getCountry(),
                'trafficSource' => $preset->getTrafficSource(),
                'age' => $preset->getAge(),
                'gender' => $preset->getGender(),
                'vertical' => $preset->getVertical(),
                'paymentModel' => $preset->getPaymentModel(),
                'cr' => $preset->getCr(),
                'basePriceCents' => $preset->getBasePriceCents(),
                'archived' => $preset->isArchived(),
                'createdAt' => $preset->getCreatedAt()->format(DATE_ATOM),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function orders(User $user): array
    {
        if ($user->getRole() === UserRole::Buyer) {
            throw new DomainException('An affiliate sees demands, not orders');
        }
        $source = $user->getRole() === UserRole::Partner
            ? $this->orders->findByPartner($user->getOrganizationId(), $user->getId())
            : $this->orders->findByOrganization($user->getOrganizationId());
        $presets = $this->presetIndex($user->getOrganizationId());
        $people = $this->people($user);
        $pricing = $this->markup->forOrganization($user->getOrganizationId());
        $rows = [];
        foreach ($source as $order) {
            $preset = $presets[$order->getPresetId()] ?? null;
            $serviceOn = $order->getServiceOn();
            $catalogCents = $order->getPriceCents();
            $soldTotal = $this->orderCost->soldTotalCents($order->getId());
            $live = !$order->isStock()
                ? $this->liveInject->countsForOrder($order->getId())
                : ['scheduled' => 0, 'nextDueAt' => null];
            $rows[] = [
                'id' => $order->getId(),
                'presetId' => $order->getPresetId(),
                'vertical' => $preset?->getVertical() ?? '',
                'trafficSource' => $preset?->getTrafficSource() ?? '',
                'age' => $preset?->getAge() ?? '',
                'gender' => $preset?->getGender() ?? '',
                'geo' => $order->getGeo(),
                'volume' => $order->getVolume(),
                'supplied' => $order->getSuppliedCount(),
                'priceCents' => $catalogCents,
                'orderCostCents' => $order->getSuppliedCount() > 0 && $soldTotal > 0 ? $soldTotal : null,
                'liveInjectScheduled' => $live['scheduled'],
                'liveInjectNextDueAt' => $live['nextDueAt'],
                'paymentModel' => $order->getPaymentModel(),
                'partnerPriceCents' => $pricing->partnerPriceCents($catalogCents),
                'stock' => $order->isStock(),
                'serviceOn' => $serviceOn?->format('Y-m-d'),
                'opensAt' => $order->getOpensAt(),
                'closesAt' => $order->getClosesAt(),
                'timezone' => $order->getTimezone(),
                'meta' => MetaMap::from($order->getMeta())->forJson(),
                'status' => $order->getStatus()->value,
                'pauseReason' => $order->getPauseReason(),
                ...$people->of($order),
                'createdAt' => $order->getCreatedAt()->format(DATE_ATOM),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function caps(User $user): array
    {
        if ($user->getRole() === UserRole::Partner) {
            throw new DomainException('A partner sees orders, not demands');
        }
        $presets = $this->presetIndex($user->getOrganizationId());
        $grouped = [];
        foreach ($this->orders->findByOrganization($user->getOrganizationId()) as $order) {
            if ($order->getStatus() !== OrderStatus::InProgress) {
                continue;
            }
            $serviceOn = $order->getServiceOn();
            $day = $order->isStock() ? 'stock' : ($serviceOn?->format('Y-m-d') ?? '');
            $key = $order->getPresetId() . '|' . $order->getPaymentModel() . '|' . $order->getGeo() . '|' . $day;
            if (!isset($grouped[$key])) {
                $preset = $presets[$order->getPresetId()] ?? null;
                $grouped[$key] = [
                    'presetId' => $order->getPresetId(),
                    'trafficSource' => $preset?->getTrafficSource() ?? '',
                    'age' => $preset?->getAge() ?? '',
                    'gender' => $preset?->getGender() ?? '',
                    'paymentModel' => $order->getPaymentModel(),
                    'cr' => $preset?->getCr() ?? 0,
                    'geo' => $order->getGeo(),
                    'stock' => $order->isStock(),
                    'serviceOn' => $order->isStock() ? null : $day,
                    'volume' => 0,
                    'supplied' => 0,
                ];
            }
            $grouped[$key]['volume'] += $order->getVolume();
            $grouped[$key]['supplied'] += $order->getSuppliedCount();
        }

        return array_values($grouped);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function offers(User $user): array
    {
        if ($user->getRole() === UserRole::Partner) {
            throw new DomainException('A partner does not see affiliate offers');
        }
        $source = $user->getRole() === UserRole::Buyer
            ? $this->offers->findByBuyer($user->getOrganizationId(), $user->getId())
            : $this->offers->findByOrganization($user->getOrganizationId());
        $organizationId = $user->getOrganizationId();
        $presets = $this->presetIndex($organizationId);
        $emails = $this->emails($organizationId);
        $buyerIds = [];
        foreach ($source as $offer) {
            $buyerIds[] = $offer->getBuyerId();
        }
        $buyerStats = $this->conversionStats->forBuyers($organizationId, $buyerIds);
        $rows = [];
        foreach ($source as $offer) {
            $preset = $presets[$offer->getPresetId()] ?? null;
            $vertical = $preset?->getVertical() ?? '';
            $trafficSource = $preset?->getTrafficSource() ?? '';
            $geo = $offer->getGeo();
            $statsKey = $this->conversionStats->key(
                $offer->getBuyerId(),
                $vertical,
                $geo,
                $trafficSource,
            );
            $buyer = $buyerStats[$statsKey] ?? ConversionStats::empty();
            $serviceOn = $offer->getServiceOn();
            $rows[] = [
                'id' => $offer->getId(),
                'presetId' => $offer->getPresetId(),
                'vertical' => $vertical,
                'trafficSource' => $trafficSource,
                'age' => $preset?->getAge() ?? '',
                'gender' => $preset?->getGender() ?? '',
                'geo' => $geo,
                'volume' => $offer->getVolume(),
                'supplied' => $offer->getSuppliedCount(),
                'stock' => $offer->isStock(),
                'serviceOn' => $serviceOn?->format('Y-m-d'),
                'status' => $offer->getStatus()->value,
                'buyerId' => $offer->getBuyerId(),
                'buyerEmail' => $emails[$offer->getBuyerId()] ?? '',
                'presetCr' => $preset?->getCr() ?? 0,
                'buyerCr' => $buyer->crPercent(),
                'decisionNote' => $offer->getDecisionNote(),
                'requestedVolume' => $offer->getRequestedVolume(),
                'buyerSold' => $buyer->sold,
                'buyerApproved' => $buyer->approved,
                'buyerRejected' => $buyer->rejected,
                'buyerWaiting' => $buyer->waiting,
                'buyerDecided' => $buyer->decided(),
                'createdAt' => $offer->getCreatedAt()->format(DATE_ATOM),
            ];
        }

        return $rows;
    }

    /**
     * Pending offers enriched for the Approvals Caps tab (admin only).
     *
     * @return array{summary: array<string, mixed>, items: list<array<string, mixed>>}
     */
    public function approvalCaps(User $admin): array
    {
        if ($admin->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can review cap approvals');
        }

        $now = $this->clock->now();
        $organizationId = $admin->getOrganizationId();
        $presets = $this->presetIndex($organizationId);
        $members = $this->members($organizationId);
        $pending = $this->offers->findPendingByOrganization($organizationId);

        $buyerIds = [];
        foreach ($pending as $offer) {
            $buyerIds[] = $offer->getBuyerId();
        }
        $buyerIds = array_values(array_unique($buyerIds));

        /** @var array<string, list<Offer>> past finished offers by buyer × vertical × geo × traffic */
        $historyBySegment = [];
        foreach ($this->offers->findFinishedByBuyers($organizationId, $buyerIds) as $offer) {
            $historyPreset = $presets[$offer->getPresetId()] ?? null;
            $segmentKey = $this->conversionStats->key(
                $offer->getBuyerId(),
                $historyPreset?->getVertical() ?? '',
                $offer->getGeo(),
                $historyPreset?->getTrafficSource() ?? '',
            );
            $historyBySegment[$segmentKey][] = $offer;
        }
        $buyerStats = $this->conversionStats->forBuyers($organizationId, $buyerIds);

        $weekAgo = $now->modify('-7 days');
        $approvedThisWeek = $this->offers->countCreatedSince(
            $organizationId,
            $weekAgo,
            [OfferStatus::Approved->value, OfferStatus::Finished->value],
        );
        $rejectedThisWeek = $this->offers->countCreatedSince(
            $organizationId,
            $weekAgo,
            [OfferStatus::Rejected->value],
        );

        $items = [];
        $riskTotal = 0;
        $highRisk = 0;
        $oldestWaitingMs = null;
        foreach ($pending as $offer) {
            $preset = $presets[$offer->getPresetId()] ?? null;
            $buyer = $members[$offer->getBuyerId()] ?? null;
            $vertical = $preset?->getVertical() ?? '';
            $trafficSource = $preset?->getTrafficSource() ?? '';
            $geo = $offer->getGeo();
            $statsKey = $this->conversionStats->key($offer->getBuyerId(), $vertical, $geo, $trafficSource);
            $stats = $buyerStats[$statsKey] ?? ConversionStats::empty();
            $presetCr = $preset?->getCr() ?? 0;
            $buyerCr = $stats->crPercent();
            $past = $this->pastCapsForBuyer($historyBySegment[$statsKey] ?? [], $offer->getId());
            $risk = $this->capRisk->score(
                $now,
                $buyer?->getCreatedAt() ?? $offer->getCreatedAt(),
                $offer->getVolume(),
                $presetCr,
                $buyerCr,
                array_map(
                    static fn (array $row): array => [
                        'volume' => $row['volume'],
                        'supplied' => $row['supplied'],
                    ],
                    $past,
                ),
            );
            $waitingMs = max(0, (int) (($now->getTimestamp() - $offer->getCreatedAt()->getTimestamp()) * 1000));
            $riskTotal += $risk['score'];
            if ($risk['level'] === 'high') {
                $highRisk++;
            }
            if ($oldestWaitingMs === null || $waitingMs > $oldestWaitingMs) {
                $oldestWaitingMs = $waitingMs;
            }
            $filled = 0;
            foreach ($past as $row) {
                if ($row['volume'] > 0 && $row['supplied'] >= (int) ceil($row['volume'] * 0.9)) {
                    $filled++;
                }
            }
            $serviceOn = $offer->getServiceOn();
            $items[] = [
                'id' => $offer->getId(),
                'volume' => $offer->getVolume(),
                'stock' => $offer->isStock(),
                'serviceOn' => $serviceOn?->format('Y-m-d'),
                'geo' => $geo,
                'vertical' => $vertical,
                'trafficSource' => $trafficSource,
                'paymentModel' => $preset?->getPaymentModel() ?? '',
                'priceCents' => $preset?->getBasePriceCents() ?? 0,
                'presetCr' => $presetCr,
                'buyerCr' => $buyerCr,
                'buyerSold' => $stats->sold,
                'buyerApproved' => $stats->approved,
                'buyerRejected' => $stats->rejected,
                'buyerWaiting' => $stats->waiting,
                'buyerDecided' => $stats->decided(),
                'createdAt' => $offer->getCreatedAt()->format(DATE_ATOM),
                'waitingMs' => $waitingMs,
                'buyer' => [
                    'id' => $offer->getBuyerId(),
                    'email' => $buyer?->getEmail() ?? '',
                    'createdAt' => ($buyer?->getCreatedAt() ?? $offer->getCreatedAt())->format(DATE_ATOM),
                ],
                'pastCaps' => $past,
                'fulfilment' => [
                    'done' => $filled,
                    'total' => count($past),
                ],
                'risk' => $risk,
            ];
        }

        $waiting = count($items);

        return [
            'summary' => [
                'waiting' => $waiting,
                'averageRisk' => $waiting > 0 ? (int) round($riskTotal / $waiting) : null,
                'approvedThisWeek' => $approvedThisWeek,
                'rejectedThisWeek' => $rejectedThisWeek,
                'oldestWaitingMs' => $oldestWaitingMs,
                'highRisk' => $highRisk,
            ],
            'items' => $items,
        ];
    }

    /**
     * Finished offers in the same buyer × vertical × geo × traffic segment (same key as buyer CR).
     *
     * @param list<Offer> $offers
     * @return list<array{id: string, day: string|null, volume: int, supplied: int, fill: float}>
     */
    private function pastCapsForBuyer(array $offers, string $excludeId): array
    {
        $ranked = [];
        foreach ($offers as $offer) {
            if ($offer->getId() === $excludeId) {
                continue;
            }
            $serviceOn = $offer->getServiceOn();
            $ranked[] = [
                'sort' => $serviceOn?->getTimestamp() ?? $offer->getCreatedAt()->getTimestamp(),
                'offer' => $offer,
            ];
        }
        usort($ranked, static fn (array $left, array $right): int => $left['sort'] <=> $right['sort']);
        $ranked = array_slice($ranked, -10);
        $rows = [];
        foreach ($ranked as $entry) {
            /** @var Offer $offer */
            $offer = $entry['offer'];
            $serviceOn = $offer->getServiceOn();
            $volume = $offer->getVolume();
            $supplied = $offer->getSuppliedCount();
            $rows[] = [
                'id' => $offer->getId(),
                'day' => $serviceOn?->format('Y-m-d'),
                'volume' => $volume,
                'supplied' => $supplied,
                'fill' => $volume > 0 ? min(1.0, $supplied / $volume) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, Preset>
     */
    private function presetIndex(string $organizationId): array
    {
        $index = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            $index[$preset->getId()] = $preset;
        }

        return $index;
    }

    private function people(User $user): OrderPeople
    {
        $partners = [];
        foreach ($this->users->findByOrganization($user->getOrganizationId()) as $member) {
            if ($member->getRole() === UserRole::Partner) {
                $partners[$member->getId()] = $member;
            }
        }

        return new OrderPeople(
            $partners,
            $this->companies->namesByAccount($user->getOrganizationId()),
            $this->assets->openersOf(array_keys($partners), AssetKind::Order),
        );
    }

    /**
     * @return array<string, string>
     */
    private function emails(string $organizationId): array
    {
        $emails = [];
        foreach ($this->users->findByOrganization($organizationId) as $member) {
            $emails[$member->getId()] = $member->getEmail();
        }

        return $emails;
    }

    /**
     * @return array<string, User>
     */
    private function members(string $organizationId): array
    {
        $index = [];
        foreach ($this->users->findByOrganization($organizationId) as $member) {
            $index[$member->getId()] = $member;
        }

        return $index;
    }
}