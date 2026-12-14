<?php

declare(strict_types=1);

namespace App\Context\Lead;

/**
 * Either an explicit uuid list (page pick) or journal filters (select all matching).
 */
final readonly class LeadBulkSelection
{
    public const int MAX = 2000;

    /**
     * @param list<string>|null $uuids
     */
    public function __construct(
        public ?array $uuids = null,
        public ?LeadListQuery $filters = null,
        public string $partnerEmail = '',
        public string $affiliateEmail = '',
    ) {}

    public function matchAll(): bool
    {
        return $this->filters !== null;
    }
}
