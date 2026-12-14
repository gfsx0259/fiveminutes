<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Identity\KratosAdmin;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\Team\MemberMissingException;
use App\Context\Team\MemberRepository;
use App\Context\Team\Seat;
use App\Context\Team\TeamDesk;
use App\Context\User\ApiKeys;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class AccountAccessDesk
{
    public function __construct(
        private AdminGate $gate,
        private CompanyLookup $lookup,
        private CompanyAudit $audit,
        private MemberRepository $members,
        private TeamDesk $team,
        private KratosAdmin $kratos,
        private ApiKeys $keys,
        private Notifier $notifier,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function issueKey(User $admin, string $id): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        if ($company->getRole() !== UserRole::Buyer) {
            throw new DomainException('Only affiliates send leads with an API key');
        }
        $account = $this->lookup->account($company);
        $account->issueApiKey($this->keys->issue(), $this->clock);
        $this->entityManager->persist($account);
        $this->audit->record($admin, $company, EventCategory::Security, 'Issued a new API key, the old one stopped working');
        $this->notifier->tell(
            $account,
            NoticeKind::ApiKeyIssued,
            'A new API key was issued',
            'The old key stopped working. Open the Integration page to copy the new one.',
            '/integration',
        );
        $this->entityManager->run();

        return $this->lookup->frontId($company);
    }

    public function removeMember(User $admin, string $id, string $memberId): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        $account = $this->lookup->account($company);
        if ($memberId === $account->getId()) {
            throw new DomainException('The owner cannot be removed from the account');
        }
        $member = $this->members->findInAccount($account->getId(), $memberId) ?? throw new MemberMissingException();
        $this->audit->record($admin, $company, EventCategory::Accounts, sprintf('Removed %s from the account', $member->getEmail()));
        $this->team->remove(new Seat($account, null, $admin), $member->getId());

        return $this->lookup->frontId($company);
    }

    public function resetTwoFactor(User $admin, string $id, string $memberId, string $reason): string
    {
        $this->access($admin);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new InvalidArgumentException('Write the reason in at least 5 characters');
        }
        $company = $this->lookup->company($admin, $id);
        $account = $this->lookup->account($company);
        $owner = $memberId === $account->getId();
        $member = $owner ? null : ($this->members->findInAccount($account->getId(), $memberId) ?? throw new MemberMissingException());
        $identityId = $owner ? $account->getIdentityId() : $member?->getIdentityId();
        $email = $owner ? $account->getEmail() : (string) $member?->getEmail();
        if ($identityId === null) {
            throw new DomainException('This person has not signed up yet');
        }

        $this->kratos->resetSecondFactor($identityId);
        $this->audit->record($admin, $company, EventCategory::Security, sprintf('Reset two-factor sign-in for %s', $email));
        $subject = 'Two-factor sign-in was reset';
        $body = sprintf('Your manager reset two-factor sign-in for %s. Reason: %s. Sign in with your password and turn it on again in the profile.', $email, $reason);
        if ($owner) {
            $this->notifier->tell($account, NoticeKind::TwoFactorReset, $subject, $body, '/profile');
        } else {
            $this->notifier->mail($email, $subject, $body);
        }
        $this->entityManager->run();

        return $this->lookup->frontId($company);
    }

    private function access(User $admin): void
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
    }
}
