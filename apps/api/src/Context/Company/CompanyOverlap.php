<?php

declare(strict_types=1);

namespace App\Context\Company;

final readonly class CompanyOverlap
{
    public function __construct(
        public string $kind,
        public string $value,
        public string $firstId,
        public string $secondId,
    ) {}

    public function pairKey(): string
    {
        $ids = [$this->firstId, $this->secondId];
        sort($ids);

        return implode(':', $ids);
    }
}
