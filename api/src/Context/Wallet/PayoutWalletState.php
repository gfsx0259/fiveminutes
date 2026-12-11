<?php

declare(strict_types=1);

namespace App\Context\Wallet;

enum PayoutWalletState: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
