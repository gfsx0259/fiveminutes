<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminRole;
use App\Context\User\InviteRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;

final readonly class ManagerRoster
{
    public function __construct(
        private UserRepository $users,
        private InviteRepository $invites,
        private Clock $clock,
    ) {}

    /**
     * @return list<array{id: string, email: string, name: string, roles: list<string>, status: string, headId: string|null, online: bool}>
     */
    public function payload(string $organizationId): array
    {
        $now = $this->clock->now();
        $managers = [];
        foreach ($this->users->findByOrganization($organizationId) as $user) {
            if ($user->getRole() === UserRole::Admin) {
                $managers[] = [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'name' => $this->nameOf($user->getName(), $user->getEmail()),
                    'roles' => $this->values($user->adminRoles()),
                    'status' => $user->getStatus()->value,
                    'headId' => $user->getHeadId(),
                    'online' => $user->isOnline($now),
                ];
            }
        }
        foreach ($this->invites->findActiveByOrganization($organizationId) as $invite) {
            if ($invite->getRole() === UserRole::Admin) {
                $managers[] = [
                    'id' => $invite->getId(),
                    'email' => $invite->getEmail(),
                    'name' => $this->nameOf($invite->getName(), $invite->getEmail()),
                    'roles' => $this->values($invite->adminRoles() ?? AdminRole::cases()),
                    'status' => 'invited',
                    'headId' => null,
                    'online' => false,
                ];
            }
        }
        usort($managers, static fn (array $left, array $right): int => strcmp($left['email'], $right['email']));

        return $managers;
    }

    public function adminByEmail(string $organizationId, string $email): ?User
    {
        $user = $this->users->findByEmail($email);

        return $user !== null && $user->getOrganizationId() === $organizationId && $user->getRole() === UserRole::Admin ? $user : null;
    }

    public function nameOf(string $name, string $email): string
    {
        $name = trim($name);

        return $name !== '' ? $name : (string) strstr($email, '@', true);
    }

    /**
     * @param list<AdminRole> $roles
     * @return list<string>
     */
    private function values(array $roles): array
    {
        return array_map(static fn (AdminRole $role): string => $role->value, $roles);
    }
}
