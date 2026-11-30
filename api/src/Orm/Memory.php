<?php

declare(strict_types=1);

namespace App\Orm;

use Cycle\ORM\ORMInterface;

/**
 * A long-running worker must not trust what its ORM remembers: the heap keeps every entity it has loaded
 * and hands the same stale object back, so a change made in the dashboard would never reach the worker.
 * A worker calls `forget()` before it reads the rows that people edit.
 */
final readonly class Memory
{
    public function __construct(private ORMInterface $orm) {}

    public function forget(): void
    {
        $this->orm->getHeap()->clean();
    }
}
