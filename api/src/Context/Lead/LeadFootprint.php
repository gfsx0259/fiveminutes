<?php

declare(strict_types=1);

namespace App\Context\Lead;

use DateTimeImmutable;

final readonly class LeadFootprint
{
    /**
     * @param list<string> $countries
     * @param list<string> $trafficSources
     */
    public function __construct(
        public string $accountId,
        public DateTimeImmutable $lastAt,
        public array $countries,
        public array $trafficSources,
    ) {}
}
