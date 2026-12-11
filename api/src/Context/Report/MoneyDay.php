<?php

declare(strict_types=1);

namespace App\Context\Report;

final readonly class MoneyDay
{
    public function __construct(
        public string $accountId,
        public int $day,
        public int $chargedCents,
        public int $creditedCents,
        public int $feeCents,
    ) {}
}
