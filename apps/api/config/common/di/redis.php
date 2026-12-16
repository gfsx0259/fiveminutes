<?php

declare(strict_types=1);

use App\Context\Lead\LeadDuplicates;

return [
    \Redis::class => static function (): \Redis {
        $redis = new \Redis();
        $redis->connect(
            (string) $_ENV['RIDER_REDIS_HOST'],
            (int) $_ENV['RIDER_REDIS_PORT'],
            1.5,
        );

        return $redis;
    },
    LeadDuplicates::class => static fn (\Redis $redis): LeadDuplicates => new LeadDuplicates(
        $redis,
        max(1, (int) ($_ENV['RIDER_DEDUP_WINDOW_DAYS'] ?? 7)),
    ),
];
