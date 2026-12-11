<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Report\ShelfGroup;
use App\Context\Report\StockOrders;
use App\Context\Report\StockShelf;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class StockBlockLots
{
    private const int SOLD_DAYS = 30;

    public function __construct(
        private StockShelf $shelf,
        private StockOrders $stockOrders,
        private StockBlockRepository $blocks,
        private PresetRepository $presets,
        private PresetMatch $match,
        private OrganizationShelfAge $shelfAge,
        private Clock $clock,
    ) {}

    public function idOf(string $buyerId, string $vertical, string $country, string $model): string
    {
        return substr(sha1(strtolower($buyerId) . '|' . strtolower($vertical) . '|' . strtoupper($country) . '|' . strtolower($model)), 0, 24);
    }

    /**
     * @return Collection<string, StockBlockLot>
     */
    public function all(string $organizationId): Collection
    {
        $policy = $this->shelfAge->forOrganization($organizationId);
        $lots = [];
        foreach ($this->shelf->groups($organizationId, $policy->horizonMinutes) as $group) {
            foreach ($this->presetsOf($organizationId, $group) as $preset) {
                $model = strtolower($preset->getPaymentModel());
                $id = $this->idOf($group->buyerId, $group->vertical, $group->country, $model);
                $lots[$id] ??= ['buyer' => $group->buyerId, 'vertical' => $group->vertical, 'country' => $group->country, 'model' => $model, 'count' => 0, 'arrivals' => [], 'price' => 0, 'biggest' => 0, 'segments' => [], 'sold' => 0];
                $lots[$id]['count'] += $group->count;
                $lots[$id]['arrivals'] = [...$lots[$id]['arrivals'], ...$group->arrivals];
                $lots[$id]['segments'][] = $group;
                if ($group->count > $lots[$id]['biggest']) {
                    $lots[$id]['biggest'] = $group->count;
                    $lots[$id]['price'] = $preset->getBasePriceCents();
                }
            }
        }

        $blocked = [];
        foreach ($this->blocks->findByOrganization($organizationId) as $block) {
            $id = $this->idOf($block->getBuyerId(), $block->getVertical(), $block->getCountry(), $block->getModel());
            $blocked[$id] = true;
            $lots[$id] ??= ['buyer' => $block->getBuyerId(), 'vertical' => $block->getVertical(), 'country' => strtoupper($block->getCountry()), 'model' => $block->getModel(), 'count' => 0, 'arrivals' => [], 'price' => $this->priceOf($organizationId, $block), 'biggest' => 0, 'segments' => [], 'sold' => 0];
        }

        $orders = $this->stockOrders->modelsSince($organizationId, $this->clock->now()->modify('-' . self::SOLD_DAYS . ' days'));
        foreach ($this->shelf->soldThrough($organizationId, $orders->getKeys(), self::SOLD_DAYS) as $tally) {
            [$buyer, $vertical, $country] = array_pad(explode('|', $tally->key), 3, '');
            $id = $this->idOf($buyer, $vertical, $country, (string) $orders->get($tally->orderId));
            if (isset($lots[$id])) {
                $lots[$id]['sold'] += $tally->count;
            }
        }

        uasort($lots, static fn (array $left, array $right): int => $right['count'] <=> $left['count']);

        $result = [];
        foreach ($lots as $id => $lot) {
            sort($lot['arrivals']);
            $result[$id] = new StockBlockLot(
                (string) $id,
                $lot['buyer'],
                $lot['vertical'],
                $lot['country'],
                $lot['model'],
                $lot['count'],
                array_slice($lot['arrivals'], -StockShelf::ARRIVALS),
                $lot['price'],
                !isset($blocked[$id]),
                $lot['sold'],
                $lot['segments'],
            );
        }

        return new ArrayCollection($result);
    }

    /**
     * @return list<Preset>
     */
    private function presetsOf(string $organizationId, ShelfGroup $group): array
    {
        if ($group->presetId !== '') {
            $preset = $this->presets->findById($group->presetId);

            return $preset instanceof Preset && !$preset->isArchived() ? [$preset] : [];
        }

        return $this->match->forSegment($organizationId, $group->vertical, $group->country, $group->trafficSource, $group->age, $group->gender);
    }

    private function priceOf(string $organizationId, StockBlock $block): int
    {
        foreach ($this->presets->findActiveByOrganization($organizationId) as $preset) {
            if (strtolower($preset->getVertical()) === $block->getVertical() && $preset->getCountry() === strtoupper($block->getCountry()) && strtolower($preset->getPaymentModel()) === $block->getModel()) {
                return $preset->getBasePriceCents();
            }
        }

        return 0;
    }
}
