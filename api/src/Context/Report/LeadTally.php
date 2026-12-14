<?php

declare(strict_types=1);

namespace App\Context\Report;

final readonly class LeadTally
{
    private const array SOLD = ['sold', 'delivered', 'approved', 'rejected'];

    public function __construct(
        public string $key,
        public int $day,
        public string $orderId,
        public string $status,
        public int $count,
    ) {}

    public function isSold(): bool
    {
        return in_array($this->status, self::SOLD, true);
    }
}
