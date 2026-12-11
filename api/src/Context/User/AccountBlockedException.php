<?php

declare(strict_types=1);

namespace App\Context\User;

use DomainException;

final class AccountBlockedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This account is blocked. Contact your manager');
    }
}
