<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\User\User;
use App\Context\User\UserRepository;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class PayoutWalletDesk
{
    public function __construct(
        private PayoutWalletRepository $wallets,
        private UserRepository $users,
        private CompanyRepository $companies,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private AdminGate $gate,
        private AdminJournal $journal,
        private Notifier $notifier,
    ) {}

    public function ensure(string $organizationId, string $accountId, WalletDirection $direction, FundsMethod $method, string $address): PayoutWallet
    {
        $address = trim($address);
        $found = $this->wallets->findOfAccount($accountId, $direction, $address);
        if ($found instanceof PayoutWallet) {
            return $found;
        }
        $wallet = new PayoutWallet($this->uuids->uuid4()->toString(), $organizationId, $accountId, $direction, $method, $address, $this->clock->now());
        $this->entityManager->persist($wallet);

        return $wallet;
    }

    public function requireUsable(PayoutWallet $wallet): void
    {
        if ($wallet->isRejected()) {
            throw new InvalidArgumentException('This payout wallet was rejected by the team, use another address');
        }
    }

    public function requirePayable(?PayoutWallet $wallet): void
    {
        if ($wallet === null || $wallet->isVerified()) {
            return;
        }
        throw new WalletNotApprovedException($wallet->isRejected()
            ? 'This wallet was rejected, reject the withdrawal or approve the wallet first'
            : 'Approve this wallet first');
    }

    public function verify(PayoutWallet $wallet, string $by): void
    {
        if ($wallet->isVerified()) {
            return;
        }
        $wallet->decide(PayoutWalletState::Verified, $by, '', $this->clock->now());
        $this->entityManager->persist($wallet);
    }

    public function decide(User $admin, string $id, PayoutWalletState $state, string $note): PayoutWallet
    {
        $this->gate->require($admin, AdminRole::Money, AdminRole::Fraud);
        $wallet = $this->owned($admin, $id);
        if ($wallet->getState() === $state) {
            return $wallet;
        }
        $account = $this->users->findByPK($wallet->getAccountId());
        $company = $this->companies->findByAccount($wallet->getAccountId());
        $before = $wallet->getState();
        $wallet->decide($state, $admin->getEmail(), $note, $this->clock->now());
        $this->entityManager->persist($wallet);
        $this->journal->record(
            $admin,
            EventCategory::Money,
            $this->sentence($state) . ' wallet ' . $this->masked($wallet) . ($wallet->getNote() === '' ? '' : ': ' . $wallet->getNote()),
            new EventTarget('account', $wallet->getAccountId(), $company?->getName() ?? ($account instanceof User ? $account->getEmail() : '')),
            [['field' => 'Wallet state', 'from' => $before->value, 'to' => $state->value]],
        );
        if ($account instanceof User && $state !== PayoutWalletState::Pending) {
            $this->notifier->tell(
                $account,
                NoticeKind::WalletDecided,
                $state === PayoutWalletState::Verified ? 'Your payout wallet was approved' : 'Your payout wallet was rejected',
                $this->masked($wallet) . ($wallet->getNote() === '' ? '' : '. ' . $wallet->getNote()),
                '/balance',
            );
        }
        $this->entityManager->run();

        return $wallet;
    }

    public function flag(User $admin, string $id, bool $on): PayoutWallet
    {
        $this->gate->require($admin, AdminRole::Money, AdminRole::Fraud);
        $wallet = $this->owned($admin, $id);
        if ($wallet->isSuspicious() === $on) {
            return $wallet;
        }
        $company = $this->companies->findByAccount($wallet->getAccountId());
        $wallet->flag($on);
        $this->entityManager->persist($wallet);
        $this->journal->record(
            $admin,
            EventCategory::Security,
            ($on ? 'Marked wallet ' : 'Cleared the suspicion on wallet ') . $this->masked($wallet) . ($on ? ' as suspicious' : ''),
            new EventTarget('account', $wallet->getAccountId(), $company?->getName() ?? ''),
        );
        $this->entityManager->run();

        return $wallet;
    }

    private function owned(User $admin, string $id): PayoutWallet
    {
        $wallet = $this->wallets->findById($id);
        if (!$wallet instanceof PayoutWallet || $wallet->getOrganizationId() !== $admin->getOrganizationId()) {
            throw new PayoutWalletMissingException();
        }

        return $wallet;
    }

    private function sentence(PayoutWalletState $state): string
    {
        return match ($state) {
            PayoutWalletState::Verified => 'Approved',
            PayoutWalletState::Rejected => 'Rejected',
            PayoutWalletState::Pending => 'Returned to the queue',
        };
    }

    public function masked(PayoutWallet $wallet): string
    {
        $address = $wallet->getAddress();

        return mb_strlen($address) > 14 ? mb_substr($address, 0, 6) . '...' . mb_substr($address, -4) : $address;
    }
}
