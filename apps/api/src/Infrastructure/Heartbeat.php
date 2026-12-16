<?php

declare(strict_types=1);

namespace App\Infrastructure;

trait Heartbeat
{
    private const string HEARTBEAT_FILE = '/tmp/worker.heartbeat';
    private const float HEARTBEAT_EVERY_SECONDS = 5.0;

    private float $beatAt = 0.0;

    protected function beat(): void
    {
        $now = microtime(true);
        if ($now - $this->beatAt < self::HEARTBEAT_EVERY_SECONDS) {
            return;
        }

        $this->beatAt = $now;
        touch(self::HEARTBEAT_FILE);
    }
}
