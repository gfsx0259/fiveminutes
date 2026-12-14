<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<StockHiddenLot>
 */
class StockHiddenLotRepository extends Repository
{
    /**
     * @return Collection<int, StockHiddenLot>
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
        string $paymentModel,
    ): ?StockHiddenLot {
        $found = $this->findOne([
            'organizationId' => $organizationId,
            'buyerId' => $buyerId,
            'country' => strtoupper(trim($country)),
            'vertical' => strtolower(trim($vertical)),
            'paymentModel' => strtolower(trim($paymentModel)),
        ]);

        return $found instanceof StockHiddenLot ? $found : null;
    }

    /**
     * Hidden buyer ids for a preset grain (country × vertical × payment_model).
     *
     * @return list<string>
     */
    public function hiddenBuyerIds(
        string $organizationId,
        string $country,
        string $vertical,
        string $paymentModel,
    ): array {
        /** @var list<StockHiddenLot> $rows */
        $rows = array_values($this->select()->where([
            'organizationId' => $organizationId,
            'country' => strtoupper(trim($country)),
            'vertical' => strtolower(trim($vertical)),
            'paymentModel' => strtolower(trim($paymentModel)),
        ])->fetchAll());
        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $row->getBuyerId();
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, true> lotKey => hidden
     */
    public function hiddenLotKeys(string $organizationId): array
    {
        $out = [];
        foreach ($this->findByOrganization($organizationId) as $row) {
            if (!$row instanceof StockHiddenLot) {
                continue;
            }
            $out[$row->lotKey()] = true;
        }

        return $out;
    }
}
