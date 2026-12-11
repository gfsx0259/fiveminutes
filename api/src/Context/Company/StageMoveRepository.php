<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<StageMove>
 */
class StageMoveRepository extends Repository
{
    /**
     * @param list<string> $companyIds
     * @return Collection<int, StageMove>
     */
    public function findByCompanies(array $companyIds): Collection
    {
        if ($companyIds === []) {
            return new ArrayCollection();
        }
        /** @var list<StageMove> $moves */
        $moves = array_values($this->select()->where('companyId', 'in', $companyIds)->orderBy('createdAt')->fetchAll());

        return new ArrayCollection($moves);
    }
}
