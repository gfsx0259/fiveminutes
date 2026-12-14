<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\User\User;

final readonly class CompanyAudit
{
    public function __construct(private AdminJournal $journal) {}

    /**
     * @param list<array{field: string, from: string, to: string}> $changes
     */
    public function record(User $admin, Company $company, EventCategory $category, string $text, array $changes = []): void
    {
        $this->journal->record($admin, $category, $text, $this->target($company), $changes);
    }

    public function target(Company $company): EventTarget
    {
        return new EventTarget('account', $company->getAccountId() ?? $company->getId(), $company->getName());
    }
}
