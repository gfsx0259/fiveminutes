<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\NoticeRepository;
use App\Context\Notice\Notifier;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Context\Wallet\PartnerFunds;
use App\Context\Wallet\TransactionKind;
use App\Context\Wallet\WalletLedger;
use App\Context\Wallet\WalletLock;
use App\Value\Money;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class BalanceDesk
{
    private const int LIMIT_CENTS = 100_000_000_00;
    private const int ASK_EVERY_SECONDS = 3600;

    public function __construct(
        private AdminGate $gate,
        private CompanyLookup $lookup,
        private CompanyAudit $audit,
        private UserRepository $users,
        private NoticeRepository $notices,
        private WalletLedger $ledger,
        private WalletLock $lock,
        private PartnerFunds $funds,
        private Notifier $notifier,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function adjust(User $admin, string $id, int $amountCents, string $reason, string $reference): string
    {
        $this->gate->require($admin, AdminRole::Money);
        if ($amountCents === 0 || abs($amountCents) > self::LIMIT_CENTS) {
            throw new InvalidArgumentException('The amount must be a non-zero sum up to $100,000,000');
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new InvalidArgumentException('Write the reason in at least 5 characters');
        }
        $company = $this->lookup->company($admin, $id);
        $account = $this->lookup->account($company);

        $this->lock->hold([$account->getId()], function () use ($admin, $company, $account, $amountCents, $reason, $reference): void {
            $fresh = $this->lock->fresh($this->users, $account->getId());
            if (!$fresh instanceof User) {
                throw new DomainException('Account not found');
            }
            $amount = new Money(abs($amountCents));
            $before = $fresh->getBalance()->cents();
            $metadata = ['reason' => $reason, 'reference' => trim($reference), 'admin' => $admin->getEmail()];
            if ($amountCents > 0) {
                $this->ledger->creditUser($fresh, $amount, TransactionKind::Adjustment, metadata: $metadata);
            } else {
                if (!$fresh->getBalance()->covers($amount)) {
                    throw new DomainException('The balance cannot go below zero');
                }
                if (!$this->funds->covers($fresh, $amount)) {
                    throw new DomainException(sprintf(
                        '%s is kept for leads that are already sold to the company and not charged yet',
                        $this->dollars($this->funds->reservedCents($fresh)),
                    ));
                }
                $this->ledger->debitUser($fresh, $amount, TransactionKind::Adjustment, metadata: $metadata);
            }
            $sign = $amountCents > 0 ? '+' : '−';
            $this->audit->record(
                $admin,
                $company,
                EventCategory::Money,
                sprintf('Adjusted the balance by %s%s: %s', $sign, $this->dollars(abs($amountCents)), $reason),
                [['field' => 'Balance', 'from' => $this->dollars($before), 'to' => $this->dollars($fresh->getBalance()->cents())]],
            );
            $this->notifier->tell(
                $fresh,
                NoticeKind::BalanceAdjusted,
                sprintf('Your balance changed by %s%s', $sign, $this->dollars(abs($amountCents))),
                $reason,
                '/balance',
            );
            $this->entityManager->run();
        });

        return $this->lookup->frontId($company);
    }

    public function askTopUp(User $admin, string $id): string
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Money);
        $company = $this->lookup->company($admin, $id);
        if ($company->getRole() !== UserRole::Partner) {
            throw new DomainException('Only partners top up their balance');
        }
        $account = $this->lookup->account($company);
        $last = $this->notices->latestOfKind($account->getId(), NoticeKind::TopUpRequested);
        if ($last !== null && $this->clock->now()->getTimestamp() - $last->getCreatedAt()->getTimestamp() < self::ASK_EVERY_SECONDS) {
            throw new DomainException('The company was already asked less than an hour ago');
        }
        $this->notifier->tell(
            $account,
            NoticeKind::TopUpRequested,
            'Please top up your balance',
            'Your manager asks you to top up the balance so your orders keep running.',
            '/balance',
        );
        $this->audit->record($admin, $company, EventCategory::Money, sprintf('Asked %s for a top-up', $company->getName()));
        $this->entityManager->run();

        return $this->lookup->frontId($company);
    }

    private function dollars(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }
}
