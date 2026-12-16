<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<BudgetAlert>
 */
class BudgetAlertRepository extends Repository
{
    public function sent(string $unitId, DateTimeInterface $periodStart, int $threshold): bool
    {
        return $this->select()
            ->where(['unitId' => $unitId, 'periodStart' => $periodStart, 'threshold' => $threshold])
            ->count() > 0;
    }

    /**
     * @return Collection<int, BudgetAlert>
     */
    public function findByUnit(string $unitId): Collection
    {
        return $this->collection(['unitId' => $unitId]);
    }
}
