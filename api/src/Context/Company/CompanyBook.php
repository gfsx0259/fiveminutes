<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\User\User;

final readonly class CompanyBook
{
    /**
     * @return array{companies: list<array<string, mixed>>, prospects: list<array<string, mixed>>, pipelines: array<string, mixed>, managers: list<array<string, mixed>>, checks: list<array<string, mixed>>}
     */
    public function payload(User $admin): array
    {
        return ['companies' => [], 'prospects' => [], 'pipelines' => [], 'managers' => [], 'checks' => []];
    }
}
