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

    public function forSale(string $organizationId, ?string $partnerId): Markup
    {
        $own = $partnerId === null ? null : $this->companies->findByAccount($partnerId)?->getMarkupPercent();

        return $own === null ? $this->forOrganization($organizationId) : new Markup($own);
    }
}
