<?php

declare(strict_types=1);

namespace App\Context\Company;

final readonly class CompanyCaps
{
    /**
     * @return array<string, list<array<string, mixed>>> caps in the DemoCap shape by account id
     */
    public function byAccount(string $organizationId): array
    {
        return [];
    }
}
