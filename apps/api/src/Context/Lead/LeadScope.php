<?php

declare(strict_types=1);

namespace App\Context\Lead;

final readonly class LeadScope
{
    /**
     * @param list<string>|null $teamIds
     * @param list<string>|null $orderIds
     * @param list<string>|null $buyerIds admin affiliate filter (in)
     * @param list<string>|null $sellerIds admin partner filter (in)
     * @param list<string>|null $excludeBuyerIds admin affiliate filter (not_in)
     * @param list<string>|null $excludeSellerIds admin partner filter (not_in)
     */
    public function __construct(
        public string $organizationId,
        public ?string $buyerId = null,
        public ?string $sellerId = null,
        public ?array $teamIds = null,
        public ?array $orderIds = null,
        public ?array $buyerIds = null,
        public ?array $sellerIds = null,
        public ?array $excludeBuyerIds = null,
        public ?array $excludeSellerIds = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->teamIds === [] || $this->orderIds === []
            || $this->buyerIds === [] || $this->sellerIds === [];
    }
}
