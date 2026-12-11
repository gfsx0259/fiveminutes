<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Lead\ConversionStatsRepository;
use App\Context\Market\Offer;
use App\Context\Market\OfferRepository;
use App\Context\Market\OfferStatus;
use App\Context\Market\PresetRepository;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final readonly class CompanyCaps
{
    public const int WINDOW_DAYS = 60;

    public function __construct(
        private OfferRepository $offers,
        private PresetRepository $presets,
        private ConversionStatsRepository $stats,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, list<array<string, mixed>>> caps in the DemoCap shape by account id
     */
    public function byAccount(string $organizationId): array
    {
        $now = $this->clock->now();
        $offers = $this->offers->findForDesk($organizationId, $now->modify('-' . self::WINDOW_DAYS . ' days'));
        if ($offers->isEmpty()) {
            return [];
        }
        $presets = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            $presets[$preset->getId()] = $preset;
        }
        $stats = $this->stats->forBuyers($organizationId, $offers->map(static fn (Offer $offer): string => $offer->getBuyerId())->toArray());
        $today = $this->midnight($now);

        $caps = [];
        foreach ($offers as $offer) {
            if ($offer->getStatus() === OfferStatus::Cancelled) {
                continue;
            }
            $preset = $presets[$offer->getPresetId()] ?? null;
            $real = $preset === null
                ? null
                : ($stats[$this->stats->key($offer->getBuyerId(), $preset->getVertical(), $offer->getGeo(), $preset->getTrafficSource())] ?? null)?->cr();
            $declared = ($preset?->getCr() ?? 0) / 100;
            $serviceOn = $offer->getServiceOn();
            $day = $serviceOn === null
                ? $this->midnight($offer->getCreatedAt())
                : $this->midnight(new DateTimeImmutable($serviceOn->format('Y-m-d'), new DateTimeZone('UTC')));
            $decidedAt = $offer->getDecidedAt();
            $status = $this->status($offer);
            $over = $offer->getStatus() === OfferStatus::Finished || ($serviceOn !== null && $day < $today);
            $caps[$offer->getBuyerId()][] = [
                'id' => $offer->getId(),
                'accountId' => $offer->getBuyerId(),
                'vertical' => $preset?->getVertical() ?? '',
                'country' => $offer->getGeo(),
                'model' => strtoupper($preset?->getPaymentModel() ?? 'cpl'),
                'capPerDay' => $offer->getVolume(),
                'priceCents' => $preset?->getBasePriceCents() ?? 0,
                'presetCr' => $declared,
                'declaredCr' => $declared,
                'realCr' => $real,
                'requestedAt' => $this->millis($offer->getCreatedAt()),
                'day' => $this->millis($day),
                'delivered' => $status === 'approved' && $over ? $offer->getSuppliedCount() : null,
                'status' => $status,
                'decidedBy' => $offer->getDecidedBy(),
                'decisionNote' => $offer->getDecisionNote(),
                'decidedAt' => $decidedAt === null ? null : $this->millis($decidedAt),
                'undoable' => $offer->canUndo(),
            ];
        }

        return $caps;
    }

    private function status(Offer $offer): string
    {
        return match ($offer->getStatus()) {
            OfferStatus::Pending => 'pending',
            OfferStatus::Approved, OfferStatus::Finished => 'approved',
            default => 'rejected',
        };
    }

    private function midnight(DateTimeInterface $at): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);
    }

    private function millis(DateTimeInterface $at): int
    {
        return $at->getTimestamp() * 1000;
    }
}
