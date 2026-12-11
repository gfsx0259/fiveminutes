<?php

declare(strict_types=1);

namespace App\Context\User;

use DomainException;

final class AccountPausedException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This account is paused. Contact your manager');
    }
}
