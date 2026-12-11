<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Clock;
use App\Context\Company\CompanyFactory;
use App\Context\Company\CompanyLinks;
use App\Context\Company\CompanyRepository;
use App\Context\Company\PipelineStore;
use App\Context\Organization\OrganizationRepository;
use App\Value\Email;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;

final readonly class Registration
{
    public function __construct(
        private InviteRepository $invites,
        private UserRepository $users,
        private OrganizationRepository $organizations,
        private UserFactory $userFactory,
        private CompanyRepository $companies,
        private CompanyFactory $companyFactory,
        private CompanyLinks $links,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function accept(string $identityId, string $email): User
    {
        $identityId = trim($identityId);
        if ($identityId === '') {
            throw new InvalidArgumentException('Identity id is empty');
        }

        $email = (new Email($email))->toString();
        $existing = $this->users->findByEmail($email);
        if ($existing !== null && $existing->getIdentityId() === $identityId) {
            return $existing;
        }
        if ($existing !== null && $existing->getIdentityId() !== null) {
            throw new IdentityAlreadyLinkedException('This email is already registered');
        }

        $byIdentity = $this->users->findByIdentityId($identityId);
        if ($byIdentity !== null && $byIdentity->getEmail() !== $email) {
            throw new IdentityAlreadyLinkedException('This identity is already linked');
        }

        $invite = $this->invites->findActiveByEmail($email);
        if ($invite === null) {
            throw new InviteMissingException('There is no invitation for this address');
        }

        $organization = $this->organizations->findById($invite->getOrganizationId());
        if ($organization === null) {
            throw new InviteMissingException('The organization of this invitation was not found');
        }

        $user = $existing ?? $this->userFactory->create($organization, $email, $invite->getRole(), $identityId);
        if ($existing !== null) {
            $user->linkIdentity($identityId, $this->clock);
        }

        $invite->accept($this->clock);
        $this->entityManager->persist($invite);
        $this->entityManager->persist($user);
        $this->settle($invite, $user);
        $this->entityManager->run();

        return $user;
    }

    private function settle(Invite $invite, User $user): void
    {
        if ($user->getRole() === UserRole::Admin) {
            $roles = $invite->adminRoles();
            if ($roles !== null) {
                $user->grantAdminRoles($roles, $this->clock);
            }
            if ($invite->getName() !== '') {
                $user->rename($invite->getName(), $this->clock);
            }

            return;
        }

        $company = $this->companies->findByEmail($user->getOrganizationId(), $user->getEmail())
            ?? $this->companyFactory->create($user->getOrganizationId(), $user->getRole(), $user->getEmail(), $user->getEmail(), PipelineStore::INVITED);
        $this->links->link($company, $user);
    }
}
