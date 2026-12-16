<?php

declare(strict_types=1);

namespace App\Context\Wallet;

enum FundsKind: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
}
