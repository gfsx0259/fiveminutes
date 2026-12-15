<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Identity\KratosAdmin;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\Invite;
use App\Context\User\InviteFactory;
use App\Context\User\InviteRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Value\Email;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class ManagerDesk
{
    public function __construct(
        private FullAccess $access,
        private ManagerRoster $roster,
        private UserRepository $users,
        private InviteRepository $invites,
        private InviteFactory $factory,
        private CompanyRepository $companies,
        private OrganizationRepository $organizations,
        private OwnerInvites $owners,
        private KratosAdmin $kratos,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @param list<string> $roles
     */
    public function invite(User $admin, string $email, string $name, array $roles): void
    {
        $this->access->require($admin);
        $email = (new Email($email))->toString();
        $organization = $this->organizations->findById($admin->getOrganizationId()) ?? throw new DomainException('Organization not found');
        if ($this->users->findByEmail($email) !== null || $this->invites->findByEmail($email) !== null || $this->companies->findByEmail($admin->getOrganizationId(), $email) !== null) {
            throw new DomainException(sprintf('The e-mail %s is already in use', $email));
        }
        $granted = $this->roles($roles);
        $invite = $this->factory->create($organization, $email, UserRole::Admin, $name, $granted);
        $this->entityManager->persist($invite);
        $this->journal->record($admin, EventCategory::Settings, sprintf('Invited %s as a manager', $email), null, [['field' => 'Roles', 'from' => 'None', 'to' => $this->titles($granted)]]);
        $this->entityManager->run();
        $this->owners->send($admin->getOrganizationId(), $email, UserRole::Admin, trim($name), $admin->getEmail());
    }

    /**
     * @param list<string> $roles
     */
    public function update(User $admin, string $id, string $name, array $roles, ?string $headId): void
    {
        $this->access->require($admin);
        $granted = $this->roles($roles);
        $user = $this->user($admin, $id);
        if ($user !== null) {
            if (!in_array(AdminRole::Accounts, $granted, true) && $this->lastAccountsHolder($admin, $user->getId())) {
                throw new DomainException('At least one manager must keep the Accounts role');
            }
            $before = $user->adminRoles();
            if ($headId !== null) {
                $this->putUnder($admin, $user, $headId);
            }
            $user->rename($name, $this->clock);
            $user->grantAdminRoles($granted, $this->clock);
            $this->entityManager->persist($user);
            $email = $user->getEmail();
        } else {
            $invite = $this->ownInvite($admin, $id);
            $before = $invite->adminRoles() ?? AdminRole::cases();
            $invite->grant($name, $granted, $this->clock);
            $this->entityManager->persist($invite);
            $email = $invite->getEmail();
        }
        $this->journal->record($admin, EventCategory::Settings, sprintf('Changed the manager roles of %s', $email), null, [['field' => 'Roles', 'from' => $this->titles($before), 'to' => $this->titles($granted)]]);
        $this->entityManager->run();
    }

    public function remove(User $admin, string $id): void
    {
        $this->access->require($admin);
        $user = $this->user($admin, $id);
        if ($user !== null) {
            if ($user->getId() === $admin->getId()) {
                throw new DomainException('You cannot remove yourself');
            }
            if (in_array(AdminRole::Accounts, $user->adminRoles(), true) && $this->lastAccountsHolder($admin, $user->getId())) {
                throw new DomainException('At least one manager must keep the Accounts role');
            }
            $identityId = $user->getIdentityId();
            $this->entityManager->delete($user);
            $email = $user->getEmail();
        } else {
            $invite = $this->ownInvite($admin, $id);
            $this->entityManager->delete($invite);
            $email = $invite->getEmail();
            $identityId = null;
        }
        $this->journal->record($admin, EventCategory::Settings, sprintf('Removed the manager %s', $email));
        $this->entityManager->run();
        if ($identityId !== null) {
            $this->kratos->remove($identityId);
        }
    }

    private function putUnder(User $admin, User $user, string $headId): void
    {
        $head = $headId === '' ? null : ($this->user($admin, $headId) ?? throw new ManagerMissingException());
        if ($head?->getId() === $user->getHeadId()) {
            return;
        }
        for ($above = $head; $above !== null; $above = $above->getHeadId() === null ? null : $this->user($admin, $above->getHeadId())) {
            if ($above->getId() === $user->getId()) {
                throw new InvalidArgumentException('A manager cannot report to themselves or to their own team');
            }
        }
        $before = $user->getHeadId() === null ? null : $this->user($admin, $user->getHeadId());
        $user->putUnder($head, $this->clock);
        $this->journal->record($admin, EventCategory::Settings, sprintf('Changed the head of %s', $user->getEmail()), null, [['field' => 'Head', 'from' => $before?->getEmail() ?? 'Nobody', 'to' => $head?->getEmail() ?? 'Nobody']]);
    }

    private function user(User $admin, string $id): ?User
    {
        $user = $this->users->findByPK(strtolower(trim($id)));

        return $user instanceof User && $user->getOrganizationId() === $admin->getOrganizationId() && $user->getRole() === UserRole::Admin ? $user : null;
    }

    private function ownInvite(User $admin, string $id): Invite
    {
        $invite = $this->invites->findInOrganization($admin->getOrganizationId(), strtolower(trim($id)));

        return $invite !== null && $invite->isActive() && $invite->getRole() === UserRole::Admin ? $invite : throw new ManagerMissingException();
    }

    private function lastAccountsHolder(User $admin, string $exceptId): bool
    {
        foreach ($this->users->findByOrganization($admin->getOrganizationId()) as $user) {
            if ($user->getRole() === UserRole::Admin && $user->getId() !== $exceptId && in_array(AdminRole::Accounts, $user->adminRoles(), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $roles
     * @return list<AdminRole>
     */
    private function roles(array $roles): array
    {
        $granted = [];
        foreach ($roles as $role) {
            $item = AdminRole::tryFrom($role) ?? throw new InvalidArgumentException('Unknown manager role: ' . $role);
            $granted[$item->value] = $item;
        }

        return array_values($granted);
    }

    /**
     * @param list<AdminRole> $roles
     */
    private function titles(array $roles): string
    {
        return $roles === [] ? 'Read only' : implode(', ', array_map(static fn (AdminRole $role): string => ucfirst($role->value), $roles));
    }
}
