<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

interface Dependency
{
    public function name(): string;

    public function check(): void;
}
