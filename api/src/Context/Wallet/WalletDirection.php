<?php

declare(strict_types=1);

namespace App\Context\Wallet;

enum WalletDirection: string
{
    case In = 'in';
    case Out = 'out';
}
