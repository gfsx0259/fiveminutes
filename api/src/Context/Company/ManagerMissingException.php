<?php

declare(strict_types=1);

namespace App\Context\Company;

use DomainException;

final class ManagerMissingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Manager was not found');
    }
}
