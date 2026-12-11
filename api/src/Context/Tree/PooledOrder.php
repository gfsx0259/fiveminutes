<?php

declare(strict_types=1);

namespace App\Context\Tree;

final readonly class PooledOrder
{
    public function __construct(
        public string $presetId,
        public string $orderId,
    ) {}
}
