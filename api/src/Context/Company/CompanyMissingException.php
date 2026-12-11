<?php

declare(strict_types=1);

namespace App\Context\Company;

use DomainException;

final class CompanyMissingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Company was not found');
    }
}
