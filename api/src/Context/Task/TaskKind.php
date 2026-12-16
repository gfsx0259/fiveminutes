<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Context\Admin\AdminRole;

enum TaskKind: string
{
    case CrmFailing = 'crm_failing';
    case LowBalance = 'low_balance';
    case FundsRequest = 'funds_request';
    case CapRequest = 'cap_request';
    case WalletRequest = 'wallet_request';
    case Overlap = 'overlap';
    case Silent = 'silent';
    case StuckStage = 'stuck_stage';
    case FailedMessages = 'failed_messages';

    public function role(): AdminRole
    {
        return match ($this) {
            self::FundsRequest, self::WalletRequest, self::FailedMessages => AdminRole::Money,
            self::Overlap => AdminRole::Fraud,
            default => AdminRole::Accounts,
        };
    }
}
