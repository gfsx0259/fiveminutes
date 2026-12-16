<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Context\Team\Permission;
use App\Context\Team\Seat;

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
    case TopUpRequested = 'top_up_requested';
    case TwoFactorReset = 'two_factor_reset';
    case ApiKeyIssued = 'api_key_issued';

    public function topic(): MailTopic
    {
        return match ($this) {
            self::DepositCredited, self::WithdrawalPaid, self::FundsRejected, self::BalanceAdjusted, self::TopUpRequested => MailTopic::Money,
            self::OrderStopped, self::DeliveryFailed => MailTopic::Orders,
            self::CapApproved, self::CapRejected, self::WalletDecided, self::AccountStatus, self::TwoFactorReset, self::ApiKeyIssued => MailTopic::Decisions,
        };
    }

    public function isMandatory(): bool
    {
        return match ($this) {
            self::AccountStatus, self::TwoFactorReset, self::ApiKeyIssued => true,
            default => false,
        };
    }

    public function isVisibleTo(Seat $seat): bool
    {
        if ($seat->isOwner()) {
            return true;
        }

        return match ($this) {
            self::DepositCredited, self::WithdrawalPaid, self::FundsRejected, self::BalanceAdjusted, self::TopUpRequested, self::WalletDecided => $seat->unitId() === null && $seat->can(Permission::WalletView),
            self::OrderStopped => $seat->can(Permission::OrdersView),
            self::CapApproved, self::CapRejected => $seat->can(Permission::DemandsView),
            self::DeliveryFailed, self::ApiKeyIssued => $seat->can(Permission::IntegrationManage),
            self::AccountStatus => true,
            self::TwoFactorReset => false,
        };
    }
}
