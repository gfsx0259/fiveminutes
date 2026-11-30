<?php

declare(strict_types=1);

namespace App\Context\Team;

enum Permission: string
{
    case LeadsView = 'leads.view';
    case LeadsManage = 'leads.manage';
    case OrdersView = 'orders.view';
    case OrdersManage = 'orders.manage';
    case DemandsView = 'demands.view';
    case DemandsManage = 'demands.manage';
    case IntegrationManage = 'integration.manage';
    case ReportsView = 'reports.view';
    case ReportsExport = 'reports.export';
    case WalletView = 'wallet.view';
    case WalletManage = 'wallet.manage';
    case TeamManage = 'team.manage';

    public function section(): string
    {
        return match ($this) {
            self::LeadsView, self::LeadsManage => 'Leads',
            self::OrdersView, self::OrdersManage => 'Orders',
            self::DemandsView, self::DemandsManage => 'Demands',
            self::IntegrationManage => 'Integration',
            self::ReportsView, self::ReportsExport => 'Reports',
            self::WalletView, self::WalletManage => 'Wallet',
            self::TeamManage => 'Team',
        };
    }
}
