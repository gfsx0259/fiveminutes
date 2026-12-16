<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\Admin\AdminRole;
use App\Context\User\AccountStatus;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;

final readonly class TaskTeam
{
    public function __construct(
        private UserRepository $users,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, User> managers by id
     */
    public function of(string $organizationId): array
    {
        $team = [];
        foreach ($this->users->findByOrganization($organizationId) as $user) {
            if ($user->getRole() === UserRole::Admin && $user->getStatus() === AccountStatus::Active) {
                $team[$user->getId()] = $user;
            }
        }

        return $team;
    }

    /**
     * @param array<string, User> $team
     * @param array<string, int> $load open tasks by manager id
     */
    public function pick(array $team, AdminRole $role, ?string $ownManagerId, array $load): ?User
    {
        $able = array_filter($team, static fn (User $user): bool => in_array($role, $user->adminRoles(), true));
        if ($able === []) {
            $able = array_filter($team, $this->hasFullAccess(...));
        }
        $now = $this->clock->now();
        $place = fn (User $user): array => [
            $user->isOnline($now) ? 0 : 1,
            $user->getId() === $ownManagerId ? 0 : 1,
            $this->leads($team, $user) ? 1 : 0,
            $load[$user->getId()] ?? 0,
            $user->getEmail(),
        ];
        usort($able, static fn (User $left, User $right): int => $place($left) <=> $place($right));

        return $able[0] ?? null;
    }

    /**
     * @param array<string, User> $team
     */
    public function isHeadOf(array $team, User $viewer, ?string $assigneeId): bool
    {
        if ($assigneeId === $viewer->getId()) {
            return false;
        }
        $headId = $assigneeId === null ? null : ($team[$assigneeId] ?? null)?->getHeadId();

        return $headId === null ? $this->hasFullAccess($viewer) : $headId === $viewer->getId();
    }

    private function hasFullAccess(User $user): bool
    {
        return count($user->adminRoles()) === count(AdminRole::cases());
    }

    /**
     * @param array<string, User> $team
     */
    private function leads(array $team, User $user): bool
    {
        foreach ($team as $member) {
            if ($member->getHeadId() === $user->getId()) {
                return true;
            }
        }

        return $this->hasFullAccess($user);
    }
}
