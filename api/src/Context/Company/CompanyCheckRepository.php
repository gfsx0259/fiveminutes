<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<CompanyCheck>
 */
class CompanyCheckRepository extends Repository
{
    /**
     * @return Collection<int, CompanyCheck>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    public function findByKey(string $organizationId, string $key): ?CompanyCheck
    {
        $found = $this->findOne(['organizationId' => $organizationId, 'pairKey' => $key]);

        return $found instanceof CompanyCheck ? $found : null;
    }
}
