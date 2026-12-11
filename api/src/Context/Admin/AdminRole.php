<?php

declare(strict_types=1);

namespace App\Context\Admin;

enum AdminRole: string
{
    case Accounts = 'accounts';
    case Money = 'money';
    case Fraud = 'fraud';
    case Presets = 'presets';
}
