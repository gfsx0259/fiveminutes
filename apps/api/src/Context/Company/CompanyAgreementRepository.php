<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<CompanyAgreement>
 */
class CompanyAgreementRepository extends Repository
{
    /**
     * @param list<string> $companyIds
     * @return Collection<int, CompanyAgreement>
     */
    public function findByCompanies(array $companyIds): Collection
    {
        if ($companyIds === []) {
            return new ArrayCollection();
        }
        /** @var list<CompanyAgreement> $agreements */
        $agreements = array_values($this->select()->where('companyId', 'in', $companyIds)->orderBy('createdAt', 'DESC')->fetchAll());

        return new ArrayCollection($agreements);
    }
}
