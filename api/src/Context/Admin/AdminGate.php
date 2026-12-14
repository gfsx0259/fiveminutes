<?php

declare(strict_types=1);

namespace App\Context\Admin;

use App\Context\User\User;
use App\Context\User\UserRole;

final readonly class AdminGate
{
    public function require(User $user, AdminRole ...$anyOf): User
    {
        if ($user->getRole() !== UserRole::Admin) {
            throw new AdminOnlyException('Only an admin can do this');
        }
        if ($anyOf === []) {
            return $user;
        }
        foreach ($user->adminRoles() as $role) {
            if (in_array($role, $anyOf, true)) {
                return $user;
            }
        }

        throw new AdminOnlyException('Your manager role does not allow this');
    }
}
