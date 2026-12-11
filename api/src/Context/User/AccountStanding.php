<?php

declare(strict_types=1);

namespace App\Context\User;

final readonly class AccountStanding
{
    public function isActive(User $account): bool
    {
        return $account->getStatus() === AccountStatus::Active;
    }

    public function requireNotBlocked(User $account): void
    {
        if ($account->getStatus() === AccountStatus::Blocked) {
            throw new AccountBlockedException();
        }
    }

    public function requireActive(User $account): void
    {
        $this->requireNotBlocked($account);
        if (!$this->isActive($account)) {
            throw new AccountPausedException();
        }
    }
}
