<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<StockLotSale>
 */
class StockLotSaleRepository extends Repository
{
    /**
     * @return Collection<int, StockLotSale>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId]);
    }

    public function findLot(
        string $organizationId,
        string $buyerId,
        string $country,
        string $vertical,
        string $trafficSource,
    ): ?StockLotSale {
        $found = $this->findOne([
            'organizationId' => $organizationId,
            'buyerId' => $buyerId,
            'country' => strtoupper(trim($country)),
            'vertical' => strtolower(trim($vertical)),
            'trafficSource' => strtolower(trim($trafficSource)),
        ]);

        return $found instanceof StockLotSale ? $found : null;
    }

    /**
     * Off-sale buyer ids for a preset grain (country × vertical × traffic).
     *
     * @return list<string>
     */
    public function offSaleBuyerIds(
        string $organizationId,
        string $country,
        string $vertical,
        string $trafficSource,
    ): array {
        /** @var list<StockLotSale> $rows */
        $rows = array_values($this->select()->where([
            'organizationId' => $organizationId,
            'country' => strtoupper(trim($country)),
            'vertical' => strtolower(trim($vertical)),
            'trafficSource' => strtolower(trim($trafficSource)),
            'onSale' => false,
        ])->fetchAll());
        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $row->getBuyerId();
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, bool> lotKey => onSale
     */
    public function onSaleByLotKey(string $organizationId): array
    {
        $out = [];
        foreach ($this->findByOrganization($organizationId) as $row) {
            if (!$row instanceof StockLotSale) {
                continue;
            }
            $out[$row->lotKey()] = $row->isOnSale();
        }

        return $out;
    }
}
