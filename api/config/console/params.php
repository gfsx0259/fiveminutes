<?php

declare(strict_types=1);

use App\Command\ClickHouseMigrateCommand;
use App\Command\RebuildConversionStatsCommand;
use App\Command\FailedMessagesCommand;
use App\Command\LeadFingerprintsCommand;
use App\Command\LeadShelfExpireCommand;
use App\Command\LiveDayInjectCommand;
use App\Command\MatchLeadsCommand;
use App\Command\OrderPoolCommand;
use App\Command\PostbackDeliverCommand;
use App\Command\PostbackDispatchCommand;
use App\Command\CrmDispatchCommand;
use App\Command\CrmImportAdaptersCommand;
use App\Command\CrmPullCommand;
use App\Command\CrmPushCommand;
use App\Command\SettleLeadsCommand;
use App\Command\DevOrgCommand;
use App\Command\DevSeedCommand;
use App\Command\DevOrdersHealthDemoCommand;
use App\Command\DevShiftLeadShelfAgeCommand;
use App\Command\DevStockCommand;
use App\Command\DevTeamCommand;
use App\Command\OfferDayCloseCommand;
use App\Command\OrderDayCloseCommand;
use App\Command\DeskTasksCommand;
use App\Command\TeamBudgetAlertsCommand;
use App\Command\UserCompanyCommand;
use App\Command\WipePipelineCommand;
use App\Command\WalletBackfillCommand;

return [
    'yiisoft/yii-console' => [
        'commands' => [
            'clickhouse:migrate' => ClickHouseMigrateCommand::class,
            'clickhouse:rebuild-conversion-stats' => RebuildConversionStatsCommand::class,
            'lead:match' => MatchLeadsCommand::class,
            'wallet:settle' => SettleLeadsCommand::class,
            'wallet:backfill' => WalletBackfillCommand::class,
            'crm:import-adapters' => CrmImportAdaptersCommand::class,
            'crm:dispatch' => CrmDispatchCommand::class,
            'crm:push' => CrmPushCommand::class,
            'crm:pull' => CrmPullCommand::class,
            'postback:dispatch' => PostbackDispatchCommand::class,
            'postback:deliver' => PostbackDeliverCommand::class,
            'live-day:inject' => LiveDayInjectCommand::class,
            'cron:offers:sync' => OfferDayCloseCommand::class,
            'cron:orders:sync' => OrderDayCloseCommand::class,
            'cron:leads:expire-stock' => LeadShelfExpireCommand::class,
            'lead:fingerprints' => LeadFingerprintsCommand::class,
            'order:pool' => OrderPoolCommand::class,
            'queue:failed' => FailedMessagesCommand::class,
            'team:budget-alerts' => TeamBudgetAlertsCommand::class,
            'desk:tasks' => DeskTasksCommand::class,
            'dev:org' => DevOrgCommand::class,
            'dev:orders-health' => DevOrdersHealthDemoCommand::class,
            'dev:seed' => DevSeedCommand::class,
            'dev:shift-shelf-age' => DevShiftLeadShelfAgeCommand::class,
            'dev:stock' => DevStockCommand::class,
            'dev:team' => DevTeamCommand::class,
            'dev:wipe-pipeline' => WipePipelineCommand::class,
            'user:company' => UserCompanyCommand::class,
        ],
    ],
];
