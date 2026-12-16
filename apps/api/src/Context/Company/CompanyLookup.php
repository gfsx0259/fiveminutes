<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\User\User;
use App\Context\User\UserRepository;
use DomainException;

final readonly class CompanyLookup
{
    public function __construct(
        private CompanyRepository $companies,
        private UserRepository $users,
    ) {}

    public function company(User $admin, string $id): Company
    {
        return $this->companies->findInOrganization($admin->getOrganizationId(), strtolower(trim($id))) ?? throw new CompanyMissingException();
    }

    public function account(Company $company): User
    {
        $account = $company->getAccountId() === null ? null : $this->users->findByPK($company->getAccountId());

        return $account instanceof User ? $account : throw new DomainException('This company has no account yet');
    }

    public function frontId(Company $company): string
    {
        return $company->getAccountId() ?? $company->getId();
    }
}
