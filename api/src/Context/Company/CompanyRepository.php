<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Company>
 */
class CompanyRepository extends Repository
{
    public function findByAccount(string $accountId): ?Company
    {
        $found = $this->findOne(['accountId' => $accountId]);

        return $found instanceof Company ? $found : null;
    }

    public function findByEmail(string $organizationId, string $email): ?Company
    {
        $found = $this->findOne(['organizationId' => $organizationId, 'email' => strtolower(trim($email))]);

        return $found instanceof Company ? $found : null;
    }

    public function findInOrganization(string $organizationId, string $id): ?Company
    {
        $found = $this->select()
            ->where(['organizationId' => $organizationId])
            ->where(static fn ($query) => $query->where('id', $id)->orWhere('accountId', $id))
            ->fetchOne();

        return $found instanceof Company ? $found : null;
    }

    /**
     * @return Collection<int, Company>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    /**
     * @return array<string, string>
     */
    public function namesByAccount(string $organizationId): array
    {
        $names = [];
        foreach ($this->collection(['organizationId' => $organizationId]) as $company) {
            if ($company->getAccountId() !== null && $company->getName() !== $company->getEmail()) {
                $names[$company->getAccountId()] = $company->getName();
            }
        }

        return $names;
    }
}
