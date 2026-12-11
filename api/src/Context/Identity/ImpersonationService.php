<?php

declare(strict_types=1);

namespace App\Context\Identity;

use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final readonly class ImpersonationService
{
    public function __construct(
        private UserRepository $users,
        private ImpersonationCookie $cookie,
        private CompanyRepository $companies,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws ImpersonationNotAllowedException
     */
    public function start(User $actor, string $targetUserId, ?string $ip = null): User
    {
        if ($actor->getRole() !== UserRole::Admin) {
            throw ImpersonationNotAllowedException::notAdmin();
        }

        if ($targetUserId === $actor->getId()) {
            throw ImpersonationNotAllowedException::yourself();
        }

        $target = $this->users->findByPK($targetUserId);
        if (!$target instanceof User) {
            throw new NoAccountException();
        }

        if ($target->getRole() === UserRole::Admin) {
            throw ImpersonationNotAllowedException::admin();
        }

        if ($target->getOrganizationId() !== $actor->getOrganizationId()) {
            throw ImpersonationNotAllowedException::foreignOrganization();
        }

        $this->logger->info('Admin impersonation started', [
            'actor_id' => $actor->getId(),
            'actor_email' => $actor->getEmail(),
            'target_id' => $target->getId(),
            'target_email' => $target->getEmail(),
            'target_role' => $target->getRole()->value,
        ]);

        $this->journal->record(
            $actor,
            EventCategory::Security,
            sprintf('Signed in as %s', $target->getEmail()),
            $this->targetOf($target),
            [],
            $target->getEmail(),
            $ip,
        );
        $this->entityManager->run();

        return $target;
    }

    public function stop(User $actor, ?User $target = null, ?string $ip = null): void
    {
        if ($target !== null) {
            $this->journal->record(
                $actor,
                EventCategory::Security,
                sprintf('Stopped looking through %s', $target->getEmail()),
                $this->targetOf($target),
                [],
                $target->getEmail(),
                $ip,
            );
            $this->entityManager->run();
        }
        $this->logger->info('Admin impersonation stopped', [
            'actor_id' => $actor->getId(),
            'actor_email' => $actor->getEmail(),
        ]);
    }

    private function targetOf(User $target): EventTarget
    {
        $company = $this->companies->findByAccount($target->getId());

        return new EventTarget('account', $target->getId(), $company?->getName() ?? $target->getEmail());
    }
}
