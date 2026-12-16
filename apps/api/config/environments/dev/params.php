<?php

declare(strict_types=1);

use App\Command\DevOrdersHealthDemoCommand;
use App\Command\DevOrgCommand;
use App\Command\DevSeedCommand;
use App\Command\DevShiftLeadShelfAgeCommand;
use App\Command\DevStockCommand;
use App\Command\DevTeamCommand;
use App\Command\WipePipelineCommand;

return [
    'yiisoft/yii-console' => [
        'commands' => [
            'dev:org' => DevOrgCommand::class,
            'dev:orders-health' => DevOrdersHealthDemoCommand::class,
            'dev:seed' => DevSeedCommand::class,
            'dev:shift-shelf-age' => DevShiftLeadShelfAgeCommand::class,
            'dev:stock' => DevStockCommand::class,
            'dev:team' => DevTeamCommand::class,
            'dev:wipe-pipeline' => WipePipelineCommand::class,
        ],
    ],
];
