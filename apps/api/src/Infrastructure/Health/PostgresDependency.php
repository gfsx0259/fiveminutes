<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Cycle\Database\DatabaseProviderInterface;

final readonly class PostgresDependency implements Dependency
{
    public function __construct(private DatabaseProviderInterface $databases) {}

    public function name(): string
    {
        return 'postgres';
    }

    public function check(): void
    {
        $this->databases->database()->query('SELECT 1')->fetchAll();
    }
}
