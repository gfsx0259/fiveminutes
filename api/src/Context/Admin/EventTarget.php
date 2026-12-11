<?php

declare(strict_types=1);

namespace App\Context\Admin;

use App\Context\Company\Company;

final readonly class EventTarget
{
    public function __construct(
        public string $kind,
        public string $id,
        public string $label,
    ) {}

    public function of(Company $company): self
    {
        return new self('account', $company->getAccountId() ?? $company->getId(), $company->getName());
    }
}
