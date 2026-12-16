<?php

declare(strict_types=1);

namespace App\Context\User;

enum AccountStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Blocked = 'blocked';
}
