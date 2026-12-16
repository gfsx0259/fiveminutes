<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * How many deliveries of one postback ended well and badly in the counted period.
 */
final readonly class PostbackTally
{
    public function __construct(
        public string $postbackId,
        public int $sent,
        public int $failed,
    ) {}
}
