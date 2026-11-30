<?php

declare(strict_types=1);

use App\Kafka\AfterMessage;
use App\Listener\CycleOrmHeapCleaner;

return [
    AfterMessage::class => [
        CycleOrmHeapCleaner::class,
    ],
];
