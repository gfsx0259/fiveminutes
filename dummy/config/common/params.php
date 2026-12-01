<?php

declare(strict_types=1);

use Cycle\Database\Config\Postgres\TcpConnectionConfig;
use Cycle\Database\Config\PostgresDriverConfig;

return [
    'application' => require __DIR__ . '/application.php',

    'yiisoft/aliases' => [
        'aliases' => require __DIR__ . '/aliases.php',
    ],
    'db' => [
        'query-logger' => null,
        'default' => 'default',
        'aliases' => [],
        'databases' => [
            'default' => ['connection' => 'postgres']
        ],
        'connections' => [
            'postgres' => new PostgresDriverConfig(
                connection: new TcpConnectionConfig(
                    database: $_ENV['TRACKING_DUMMY_POSTGRES_DB'],
                    host: $_ENV['TRACKING_DUMMY_POSTGRES_HOST'],
                    port: (int) $_ENV['TRACKING_DUMMY_POSTGRES_PORT'],
                    user: $_ENV['TRACKING_DUMMY_POSTGRES_USER'],
                    password: $_ENV['TRACKING_DUMMY_POSTGRES_PASSWORD'],
                ),
                schema: 'public',
            ),
        ],
    ],
];
