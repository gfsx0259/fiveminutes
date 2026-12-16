<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Clock;
use App\Context\Admin\AdminRole;
use App\Context\Organization\Organization;
use Ramsey\Uuid\UuidFactoryInterface;
use App\Value\Email;

final readonly class InviteFactory
{
    public function __construct(
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @param list<AdminRole>|null $adminRoles
     */
    public function create(Organization $organization, string $email, UserRole $role, string $name = '', ?array $adminRoles = null): Invite
    {
        $now = $this->clock->now();

        return new Invite(
            $this->uuids->uuid4()->toString(),
            $organization->getId(),
            (new Email($email))->toString(),
            $role,
            $now,
            $now,
            trim($name),
            $adminRoles === null ? null : array_map(static fn (AdminRole $item): string => $item->value, $adminRoles),
        );
    }
}
