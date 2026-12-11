<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Market\AccountOrders;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\User\AccountStatus;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;

final readonly class AccountStatusDesk
{
    private const array TITLES = [
        'active' => 'Active',
        'paused' => 'Paused',
        'blocked' => 'Blocked',
    ];

    private const string STOPPED_BY = 'Account ';

    public function __construct(
        private AdminGate $gate,
        private CompanyLookup $lookup,
        private CompanyAudit $audit,
        private CompanyStages $stages,
        private StageMoveRepository $moves,
        private AccountOrders $orders,
        private Notifier $notifier,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function change(User $admin, string $id, string $status, string $reason): string
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
        $next = AccountStatus::tryFrom($status) ?? throw new InvalidArgumentException('Status must be active, paused or blocked');
        $company = $this->lookup->company($admin, $id);
        $account = $this->lookup->account($company);
        $reason = mb_substr(trim($reason), 0, 400);
        $before = $account->getStatus();
        if ($before === $next) {
            return $this->lookup->frontId($company);
        }

        $account->changeStatus($next, $this->clock);
        $this->entityManager->persist($account);
        $partner = $account->getRole() === UserRole::Partner;
        if ($next !== AccountStatus::Active && $company->getStage() !== PipelineStore::STALLED) {
            $this->stages->move($company, PipelineStore::STALLED, $admin->getEmail(), self::STOPPED_BY . $next->value . ($reason === '' ? '' : ': ' . $reason));
        }
        if ($next === AccountStatus::Active) {
            $this->returnToStage($company, $admin);
        }
        $what = $partner ? 'buying' : 'lead intake';
        $text = match ($next) {
            AccountStatus::Blocked => 'Blocked the account',
            AccountStatus::Active => 'Resumed the account',
            AccountStatus::Paused => sprintf('Paused %s for the account', $what),
        };
        $this->audit->record(
            $admin,
            $company,
            EventCategory::Accounts,
            $reason === '' ? $text : $text . ': ' . $reason,
            [['field' => 'Status', 'from' => self::TITLES[$before->value], 'to' => self::TITLES[$next->value]]],
        );
        $this->notifier->tell(
            $account,
            NoticeKind::AccountStatus,
            match ($next) {
                AccountStatus::Blocked => 'Your account was blocked',
                AccountStatus::Active => 'Your account is active again',
                AccountStatus::Paused => $partner ? 'Buying is paused for your account' : 'Lead intake is paused for your account',
            },
            $reason === '' ? 'Contact your manager if you have questions.' : $reason,
        );
        $this->entityManager->run();

        if ($partner) {
            $next === AccountStatus::Active ? $this->orders->release($account, 'account') : $this->orders->stop($account, 'account');
        }

        return $this->lookup->frontId($company);
    }

    private function returnToStage(Company $company, User $admin): void
    {
        $moves = array_values($this->moves->findByCompanies([$company->getId()])->toArray());
        $last = array_pop($moves);
        $previous = array_pop($moves);
        if ($last === null || $previous === null || $company->getStage() !== PipelineStore::STALLED || !str_starts_with($last->getNote(), self::STOPPED_BY)) {
            return;
        }
        $this->stages->move($company, $previous->getStage(), $admin->getEmail(), 'Account resumed');
    }
}
