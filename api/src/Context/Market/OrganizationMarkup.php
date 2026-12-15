<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\Company\CompanyRepository;
use App\Context\Organization\OrganizationRepository;

final readonly class OrganizationMarkup
{
    private const int DEFAULT_PERCENT = 10;

    public function __construct(
        private OrganizationRepository $organizations,
        private CompanyRepository $companies,
    ) {}

    public function forOrganization(string $organizationId): Markup
    {
        $organization = $this->organizations->findById($organizationId);

        return new Markup($organization?->getMarkupPercent() ?? self::DEFAULT_PERCENT);
    }

    public function forSale(string $organizationId, ?string $partnerId, string $affiliateId): Markup
    {
        $own = $this->ownPercent($affiliateId) ?? $this->ownPercent($partnerId);

        return $own === null ? $this->forOrganization($organizationId) : new Markup($own);
    }

    private function ownPercent(?string $accountId): ?float
    {
        return $accountId === null ? null : $this->companies->findByAccount($accountId)?->getMarkupPercent();
    }
}
