<?php

declare(strict_types=1);

namespace App\Infrastructure\Orm\Listener;

use App\Infrastructure\Kafka\AfterMessage;
use Cycle\ORM\EntityManagerInterface;
use Yiisoft\Yii\Http\Event\AfterRequest;

/**
 * A long-running process forgets what the ORM loaded, and what was never saved, when its unit of work ends: an HTTP request,
 * a queue message or one poll of a CRM. Otherwise the heap hands back stale entities, edits made in the dashboard never arrive
 * and a change left by a failed request is saved together with the next one.
 */
final readonly class CycleOrmHeapCleaner
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function __invoke(AfterRequest|AfterMessage $event): void
    {
        $this->entityManager->clean(true);
    }
}
