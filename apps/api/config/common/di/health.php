<?php

declare(strict_types=1);

use App\Infrastructure\Health\ClickHouseDependency;
use App\Infrastructure\Health\KratosDependency;
use App\Infrastructure\Health\PostgresDependency;
use App\Infrastructure\Health\RedisDependency;
use App\Infrastructure\Health\Readiness;
use Beeterty\ClickHouse\Client;
use Beeterty\ClickHouse\Config;
use Cycle\Database\DatabaseProviderInterface;
use GuzzleHttp\Client as Http;
use Psr\Log\LoggerInterface;

return [
    Readiness::class => static fn (
        DatabaseProviderInterface $databases,
        LoggerInterface $logger,
    ): Readiness => new Readiness(
        [
            new PostgresDependency($databases),
            new RedisDependency($_ENV['RIDER_REDIS_HOST'], (int) $_ENV['RIDER_REDIS_PORT']),
            new ClickHouseDependency(new Client(new Config(
                host: $_ENV['RIDER_CLICKHOUSE_HOST'],
                port: (int) $_ENV['RIDER_CLICKHOUSE_PORT'],
                database: $_ENV['RIDER_CLICKHOUSE_DB'],
                username: $_ENV['RIDER_CLICKHOUSE_USER'],
                password: $_ENV['RIDER_CLICKHOUSE_PASSWORD'],
                timeout: 2,
                connectTimeout: 2,
            ))),
            new KratosDependency(new Http(['timeout' => 2, 'connect_timeout' => 2, 'http_errors' => false]), $_ENV['RIDER_KRATOS_PUBLIC']),
        ],
        $logger,
    ),
];
