<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminOnlyException;
use App\Context\Admin\AdminRole;
use App\Context\User\User;

final readonly class FullAccess
{
    public function __construct(private AdminGate $gate) {}

    public function require(User $admin): User
    {
        $this->gate->require($admin);
        if (count($admin->adminRoles()) !== count(AdminRole::cases())) {
            throw new AdminOnlyException('Only an admin with every manager role can do this');
        }

        return $admin;
    }
}
