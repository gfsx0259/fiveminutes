<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Lead\LeadFootprint;
use App\Context\Lead\LeadRepository;
use App\Context\Market\OfferRepository;
use App\Context\Market\OrderRepository;
use App\Context\Market\PresetRepository;

final readonly class CompanyReach
{
    public function __construct(
        private LeadRepository $leads,
        private OrderRepository $orders,
        private OfferRepository $offers,
        private PresetRepository $presets,
        private Millis $millis,
    ) {}

    /**
     * What the leads and the work of each account show, by account id: countries, verticals, traffic sources and the last lead.
     *
     * @return array<string, array{countries: list<string>, verticals: list<string>, trafficSources: list<string>, lastLeadAt: int|null}>
     */
    public function byAccount(string $organizationId): array
    {
        $verticals = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            $verticals[$preset->getId()] = $preset->getVertical();
        }
        $reach = [];
        foreach ($this->orders->findByOrganization($organizationId) as $order) {
            $reach[$order->getPartnerId()]['countries'][] = $order->getGeo();
            $reach[$order->getPartnerId()]['verticals'][] = $verticals[$order->getPresetId()] ?? '';
        }
        foreach ($this->offers->findByOrganization($organizationId) as $offer) {
            $reach[$offer->getBuyerId()]['countries'][] = $offer->getGeo();
            $reach[$offer->getBuyerId()]['verticals'][] = $verticals[$offer->getPresetId()] ?? '';
        }
        $footprints = [];
        foreach ([true, false] as $asSeller) {
            foreach ($this->leads->footprints($organizationId, $asSeller) as $footprint) {
                $footprints[$footprint->accountId] = $this->merge($footprints[$footprint->accountId] ?? null, $footprint);
            }
        }

        $result = [];
        foreach (array_unique([...array_keys($reach), ...array_keys($footprints)]) as $id) {
            $seen = $footprints[$id] ?? null;
            $result[$id] = [
                'countries' => $this->unique([...($reach[$id]['countries'] ?? []), ...($seen?->countries ?? [])]),
                'verticals' => $this->unique($reach[$id]['verticals'] ?? []),
                'trafficSources' => $this->unique($seen?->trafficSources ?? []),
                'lastLeadAt' => $seen === null ? null : $this->millis->of($seen->lastAt),
            ];
        }

        return $result;
    }

    private function merge(?LeadFootprint $known, LeadFootprint $other): LeadFootprint
    {
        if ($known === null) {
            return $other;
        }

        return new LeadFootprint(
            $other->accountId,
            max($known->lastAt, $other->lastAt),
            [...$known->countries, ...$other->countries],
            [...$known->trafficSources, ...$other->trafficSources],
        );
    }

    /**
     * @param list<string> $items
     * @return list<string>
     */
    private function unique(array $items): array
    {
        $items = array_values(array_unique(array_filter($items, static fn (string $item): bool => $item !== '')));
        sort($items);

        return $items;
    }
}
