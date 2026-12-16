<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\Company\Company;
use App\Context\Company\CompanyRepository;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\UserRole;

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

    /**
     * Fee taken from the partner company, else the organization default.
     * Kept for leads charged before the buyer fee and partner discount were split.
     */
    public function forSale(string $organizationId, ?string $partnerId): Markup
    {
        $own = $partnerId === null ? null : $this->companies->findByAccount($partnerId)?->getMarkupPercent();

        return $own === null ? $this->forOrganization($organizationId) : new Markup($own);
    }

    public function partnerPaysCents(string $organizationId, string $partnerId, int $catalogCents): int
    {
        return SaleSplit::of($catalogCents, $this->discountOf($partnerId), 0)->partnerPaysCents;
    }

    public function quote(string $organizationId, string $partnerId, string $buyerId, int $catalogCents): SaleSplit
    {
        return SaleSplit::of($catalogCents, $this->discountOf($partnerId), $this->feeOf($organizationId, $buyerId));
    }

    /** Partner paid the catalog; the fee came off that full price. */
    public function legacySplit(string $organizationId, ?string $partnerId, int $catalogCents): SaleSplit
    {
        $pricing = $this->forSale($organizationId, $partnerId);
        $catalogCents = max(0, $catalogCents);

        return SaleSplit::stored($catalogCents, $catalogCents, $pricing->platformFeeCents($catalogCents));
    }

    private function discountOf(string $partnerId): float
    {
        $company = $this->companies->findByAccount($partnerId);

        return $company instanceof Company && $company->getRole() === UserRole::Partner
            ? ($company->getDiscountPercent() ?? 0.0)
            : 0.0;
    }

    private function feeOf(string $organizationId, string $buyerId): float
    {
        $company = $this->companies->findByAccount($buyerId);
        if ($company instanceof Company && $company->getRole() === UserRole::Buyer && $company->getMarkupPercent() !== null) {
            return $company->getMarkupPercent();
        }

        return $this->forOrganization($organizationId)->getPercent();
    }
}
