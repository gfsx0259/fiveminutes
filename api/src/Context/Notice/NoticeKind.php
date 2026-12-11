<?php

declare(strict_types=1);

namespace App\Context\Notice;

enum NoticeKind: string
{
    case DepositCredited = 'deposit_credited';
    case WithdrawalPaid = 'withdrawal_paid';
    case FundsRejected = 'funds_rejected';
    case BalanceAdjusted = 'balance_adjusted';
    case OrderStopped = 'order_stopped';
    case CapApproved = 'cap_approved';
    case CapRejected = 'cap_rejected';
    case WalletDecided = 'wallet_decided';
    case DeliveryFailed = 'delivery_failed';
    case AccountStatus = 'account_status';
}
