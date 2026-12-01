<?php

declare(strict_types=1);

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\DatabaseManager;
use Cycle\Database\DatabaseProviderInterface;
use Yiisoft\Definitions\Reference;

/** @var array $params */

return [
    DatabaseProviderInterface::class => Reference::to(DatabaseManager::class),
    DatabaseManager::class => new DatabaseManager(new DatabaseConfig($params['db'])),
];
