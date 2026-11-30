<?php

declare(strict_types=1);

namespace App\Context\Postback;

final readonly class PostbackProbe
{
    public function __construct(
        public ?int $code,
        public string $body,
        public string $error,
        public int $durationMs,
        public bool $retryable,
    ) {}

    public function succeeded(): bool
    {
        return $this->code !== null && $this->code >= 200 && $this->code < 300;
    }
}
