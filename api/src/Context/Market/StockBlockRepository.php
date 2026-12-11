<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<StockBlock>
 */
class StockBlockRepository extends Repository
{
    /**
     * @return Collection<int, StockBlock>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId]);
    }

    /**
     * @return Collection<int, StockBlock>
     */
    public function findForSegment(string $organizationId, string $vertical, string $country, string $model): Collection
    {
        return $this->collection([
            'organizationId' => $organizationId,
            'vertical' => strtolower($vertical),
            'country' => strtoupper($country),
            'model' => strtolower($model),
        ]);
    }

    public function findGroup(string $organizationId, string $buyerId, string $vertical, string $country, string $model): ?StockBlock
    {
        $found = $this->select()->where([
            'organizationId' => $organizationId,
            'buyerId' => $buyerId,
            'vertical' => strtolower($vertical),
            'country' => strtoupper($country),
            'model' => strtolower($model),
        ])->fetchOne();

        return $found instanceof StockBlock ? $found : null;
    }
}
