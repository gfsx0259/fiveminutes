<?php

declare(strict_types=1);

namespace App\Context\Wallet;

enum FundsStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
