<?php

declare(strict_types=1);

namespace App\Context\Admin;

enum EventCategory: string
{
    case Money = 'money';
    case Accounts = 'accounts';
    case Marketplace = 'marketplace';
    case Settings = 'settings';
    case Security = 'security';
    case Integrations = 'integrations';
}
