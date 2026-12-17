<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Beeterty\ClickHouse\Client;

final readonly class ClickHouseDependency implements Dependency
{
    public function __construct(private Client $client) {}

    public function name(): string
    {
        return 'clickhouse';
    }

    public function check(): void
    {
        if (!$this->client->ping()) {
            throw new DependencyException('ClickHouse did not answer the ping');
        }
    }
}
