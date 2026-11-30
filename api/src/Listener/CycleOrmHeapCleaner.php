<?php

declare(strict_types=1);

namespace App\Listener;

use App\Kafka\AfterMessage;
use App\Orm\Memory;
use Yiisoft\Yii\Http\Event\AfterRequest;

/**
 * A long-running process forgets what the ORM loaded when its unit of work ends: an HTTP request or a queue message.
 */
final readonly class CycleOrmHeapCleaner
{
    public function __construct(private Memory $memory) {}

    public function __invoke(AfterRequest|AfterMessage $event): void
    {
        $this->memory->forget();
    }
}
