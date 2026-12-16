<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Context\Company\CompanyLookup;
use App\Context\Company\CompanyRepository;
use App\Context\Organization\OrganizationRepository;
use DomainException;

final readonly class SignalBook
{
    public function __construct(
        private OrganizationRepository $organizations,
        private CompanyRepository $companies,
        private CompanyLookup $lookup,
        private CompanySignals $accounts,
        private OverlapSignals $overlaps,
        private RequestSignals $requests,
    ) {}

    /**
     * @return list<Signal>
     */
    public function of(string $organizationId): array
    {
        $organization = $this->organizations->findById($organizationId) ?? throw new DomainException('Organization not found');
        $companies = $this->companies->findByOrganization($organizationId);
        $cards = [];
        foreach ($companies as $company) {
            $id = $this->lookup->frontId($company);
            $cards[$id] = new SignalCompany($id, $company->getName(), $company->getManagerId());
        }

        return [
            ...$this->accounts->of($organization, $companies, $cards),
            ...$this->overlaps->of($organization, $cards),
            ...$this->requests->of($organizationId, $cards),
        ];
    }
}
