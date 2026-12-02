<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Context\User\User;
use App\Context\User\UserRole;

enum TeamProfile: string
{
    case Partner = 'partner';
    case Buyer = 'buyer';

    public static function forAccount(User $account): ?self
    {
        return match ($account->getRole()) {
            UserRole::Partner => self::Partner,
            UserRole::Buyer => self::Buyer,
            UserRole::Admin => null,
        };
    }

    public static function require(User $account): self
    {
        return self::forAccount($account) ?? throw new NotTeamLeadException('Teams are kept by partner and buyer accounts');
    }

    public static function everything(User $account): Permissions
    {
        return self::forAccount($account)?->all() ?? new Permissions(Permission::cases());
    }

    public function cabinet(): string
    {
        return $this->value;
    }

    public function hasBudget(): bool
    {
        return $this === self::Partner;
    }

    public function takesDeposits(): bool
    {
        return $this === self::Partner;
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Partner => [
                Permission::LeadsView, Permission::LeadsManage, Permission::OrdersView, Permission::OrdersManage,
                Permission::ReportsView, Permission::ReportsExport, Permission::WalletView, Permission::WalletManage,
                Permission::TeamManage,
            ],
            self::Buyer => [
                Permission::LeadsView, Permission::LeadsManage, Permission::DemandsView, Permission::DemandsManage,
                Permission::IntegrationManage, Permission::ReportsView, Permission::ReportsExport,
                Permission::WalletView, Permission::WalletManage, Permission::TeamManage,
            ],
        };
    }

    public function all(): Permissions
    {
        return new Permissions($this->permissions());
    }

    public function offers(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    public function rights(TeamRole $role): Permissions
    {
        $view = match ($this) {
            self::Partner => [Permission::LeadsView, Permission::OrdersView, Permission::ReportsView, Permission::WalletView],
            self::Buyer => [Permission::LeadsView, Permission::DemandsView, Permission::ReportsView, Permission::WalletView],
        };
        $work = match ($this) {
            self::Partner => [Permission::LeadsManage, Permission::OrdersManage, Permission::ReportsExport],
            self::Buyer => [Permission::LeadsManage, Permission::DemandsManage, Permission::IntegrationManage, Permission::ReportsExport],
        };

        return match ($role) {
            TeamRole::View => new Permissions($view),
            TeamRole::Edit => new Permissions([...$view, ...$work]),
            TeamRole::Finance => new Permissions([
                $this === self::Partner ? Permission::OrdersView : Permission::DemandsView,
                Permission::ReportsView,
                Permission::ReportsExport,
                Permission::WalletView,
                Permission::WalletManage,
            ]),
            TeamRole::Full => $this->all(),
        };
    }

    public function roleOf(Permissions $permissions): ?TeamRole
    {
        foreach (TeamRole::cases() as $role) {
            if ($this->rights($role)->equals($permissions)) {
                return $role;
            }
        }

        return null;
    }

    public function describeRole(TeamRole $role): string
    {
        return match ($role) {
            TeamRole::View => 'Sees everything in their team, changes nothing',
            TeamRole::Edit => $this === self::Partner
                ? 'Buys leads, runs orders and works with leads, cannot add funds'
                : 'Sends leads, runs demands and the integration, cannot withdraw',
            TeamRole::Finance => $this === self::Partner
                ? 'Budget, spend and reports, lead contacts hidden'
                : 'Earnings, payouts and reports, lead contacts hidden',
            TeamRole::Full => 'Every action, leads people and sub-teams below',
        };
    }

    public function label(Permission $permission): string
    {
        return match ($permission) {
            Permission::LeadsView => 'See lead contacts',
            Permission::LeadsManage => 'Work with leads',
            Permission::OrdersView => 'See orders and stock',
            Permission::OrdersManage => 'Buy leads and manage orders',
            Permission::DemandsView => 'See demands and caps',
            Permission::DemandsManage => 'Open demands',
            Permission::IntegrationManage => 'Run the integration',
            Permission::ReportsView => $this === self::Partner ? 'See dashboard and reports' : 'See performance',
            Permission::ReportsExport => 'Export CSV',
            Permission::WalletView => 'See balance and transactions',
            Permission::WalletManage => $this === self::Partner ? 'Add funds' : 'Withdraw',
            Permission::TeamManage => 'Lead the team',
        };
    }

    public function describe(Permission $permission): string
    {
        return match ($permission) {
            Permission::LeadsView => $this === self::Partner
                ? 'Email and phone of bought leads, hidden without this right'
                : 'Email and phone of sent leads, hidden without this right',
            Permission::LeadsManage => $this === self::Partner
                ? 'Approve, reject and deliver leads'
                : 'Approve and reject the leads the team sent',
            Permission::OrdersView => 'My orders and Buy leads pages',
            Permission::OrdersManage => 'Buy from stock, create, pause, resume and finish orders',
            Permission::DemandsView => 'Demands page with caps of open orders',
            Permission::DemandsManage => 'Ask for volume on presets for the team',
            Permission::IntegrationManage => 'API key, docs and test lead on the Integration page',
            Permission::ReportsView => $this === self::Partner ? 'Dashboard and Reports pages' : 'Performance page',
            Permission::ReportsExport => 'Download leads, demands, reports and transactions',
            Permission::WalletView => 'Account balance and Transactions page',
            Permission::WalletManage => $this === self::Partner
                ? 'Top up and withdraw the account balance'
                : 'Withdraw earnings from the account balance',
            Permission::TeamManage => $this === self::Partner
                ? 'Invite people, build sub-teams and hand out budgets below their own place'
                : 'Invite people and build sub-teams below their own place',
        };
    }
}
