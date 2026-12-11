<?php

declare(strict_types=1);

namespace App\Context\Market;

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
}