<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Redis;

final readonly class RedisDependency implements Dependency
{
    public function __construct(
        private string $host,
        private int $port,
    ) {}

    public function name(): string
    {
        return 'redis';
    }

    public function check(): void
    {
        $redis = new Redis();
        $redis->connect($this->host, $this->port, 1.5, null, 0, 1.5);
        $redis->ping();
        $redis->close();
    }
}
