<?php

declare(strict_types=1);

namespace App\Context\Report;

final readonly class ShelfGroup
{
    /**
     * @param list<int> $arrivals
     */
    public function __construct(
        public string $buyerId,
        public string $vertical,
        public string $country,
        public string $trafficSource,
        public string $age,
        public string $gender,
        public string $presetId,
        public int $count,
        public array $arrivals,
    ) {}
}
