<?php

declare(strict_types=1);

use App\Infrastructure\Kafka\AfterMessage;
use App\Infrastructure\Orm\Listener\CycleOrmHeapCleaner;

return [
    AfterMessage::class => [
        CycleOrmHeapCleaner::class,
    ],
];
