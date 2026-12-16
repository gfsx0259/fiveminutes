<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\CompanyAdjustForm;
use App\Api\Form\Admin\CompanyAgreementForm;
use App\Api\Form\Admin\CompanyChangeForm;
use App\Api\Form\Admin\CompanyCreateForm;
use App\Api\Form\Admin\CompanyReasonForm;
use App\Api\Form\Admin\CompanyStageForm;
use App\Api\Form\Admin\CompanyStatusForm;
use App\Context\Admin\AdminRole;
use App\Context\Company\AccountAccessDesk;
use App\Context\Company\AccountStatusDesk;
use App\Context\Company\BalanceDesk;
use App\Context\Company\CompanyDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class CompanyController
{
    public function __construct(
        private CompanyAnswers $answers,
        private CompanyDesk $companies,
        private AccountStatusDesk $statuses,
        private BalanceDesk $balances,
        private AccountAccessDesk $access,
        private CurrentRoute $route,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->answers->show();
    }

    public function create(CompanyCreateForm $form): ResponseInterface
    {
        return $this->answers->run(
            fn (User $admin): string => $this->companies->create($admin, $form->role, $form->name, $form->email, $form->telegram, $form->manager, $form->note, $form->start),
            AdminRole::Accounts,
            AdminRole::Fraud,
        );
    }

    public function invite(): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->companies->invite($admin, $this->id()), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function change(CompanyChangeForm $form): ResponseInterface
    {
        return $this->answers->run(
            fn (User $admin): string => $this->companies->change($admin, $this->id(), $form->name, $form->telegram, $form->manager, $form->note, $form->geos, $form->verticals, $form->markupPercent, $form->discountPercent),
            AdminRole::Accounts,
            AdminRole::Fraud,
        );
    }

    public function status(CompanyStatusForm $form): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->statuses->change($admin, $this->id(), $form->status, $form->reason), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function stage(CompanyStageForm $form): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->companies->move($admin, $this->id(), $form->stage, $form->note), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function agreement(CompanyAgreementForm $form): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->companies->agree($admin, $this->id(), $form->text), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function adjust(CompanyAdjustForm $form): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->balances->adjust($admin, $this->id(), $form->amountCents, $form->reason, $form->reference), AdminRole::Money);
    }

    public function askTopUp(): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->balances->askTopUp($admin, $this->id()), AdminRole::Accounts, AdminRole::Money);
    }

    public function issueKey(): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->access->issueKey($admin, $this->id()), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function removeMember(): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->access->removeMember($admin, $this->id(), $this->member()), AdminRole::Accounts, AdminRole::Fraud);
    }

    public function resetTwoFactor(CompanyReasonForm $form): ResponseInterface
    {
        return $this->answers->run(fn (User $admin): string => $this->access->resetTwoFactor($admin, $this->id(), $this->member(), $form->reason), AdminRole::Accounts, AdminRole::Fraud);
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }

    private function member(): string
    {
        return (string) $this->route->getArgument('member');
    }
}
