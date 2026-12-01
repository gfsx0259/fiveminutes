<?php

declare(strict_types=1);

namespace App\Infrastructure\Orm\Listener;

use App\Infrastructure\Kafka\AfterMessage;
use Cycle\ORM\ORMInterface;
use Yiisoft\Yii\Http\Event\AfterRequest;

/**
 * A long-running process forgets what the ORM loaded when its unit of work ends: an HTTP request, a queue message
 * or one poll of a CRM. Otherwise the heap hands back stale entities and edits made in the dashboard never arrive.
 */
final readonly class CycleOrmHeapCleaner
{
    public function __construct(private ORMInterface $orm) {}

    public function __invoke(AfterRequest|AfterMessage $event): void
    {
        $this->orm->getHeap()->clean();
    }
}
