<?php

declare(strict_types=1);

namespace App\Context\Lead;

final readonly class LeadScope
{
    /**
     * @param list<string>|null $teamIds
     * @param list<string>|null $orderIds
     */
    public function __construct(
        public string $organizationId,
        public ?string $buyerId = null,
        public ?string $sellerId = null,
        public ?array $teamIds = null,
        public ?array $orderIds = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->teamIds === [] || $this->orderIds === [];
    }
}
