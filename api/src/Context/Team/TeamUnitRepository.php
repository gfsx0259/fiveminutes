<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<TeamUnit>
 */
class TeamUnitRepository extends Repository
{
    /**
     * @return list<string>
     */
    public function budgetedAccountIds(): array
    {
        $ids = [];
        foreach ($this->select()->where('budgetCents', '!=', null)->fetchAll() as $unit) {
            if ($unit instanceof TeamUnit) {
                $ids[$unit->getAccountId()] = true;
            }
        }

        return array_keys($ids);
    }

    public function treeOf(string $accountId): TeamTree
    {
        /** @var list<TeamUnit> $units */
        $units = array_values($this->select()->where(['accountId' => $accountId])->orderBy('createdAt')->fetchAll());

        return new TeamTree($units);
    }

    /**
     * @return Collection<int, TeamUnit>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId]);
    }
}
