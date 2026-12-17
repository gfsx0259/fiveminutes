<?php

declare(strict_types=1);

namespace App\Infrastructure\Log;

final class RequestId
{
    private ?string $value = null;

    public function start(string $value): void
    {
        $this->value = $value;
    }

    public function finish(): void
    {
        $this->value = null;
    }

    public function value(): ?string
    {
        return $this->value;
    }
}
