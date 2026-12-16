<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Psr\Log\LoggerInterface;
use Throwable;

final readonly class Readiness
{
    /**
     * @param list<Dependency> $dependencies
     */
    public function __construct(
        private array $dependencies,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, bool>
     */
    public function run(): array
    {
        $results = [];

        foreach ($this->dependencies as $dependency) {
            try {
                $dependency->check();
                $results[$dependency->name()] = true;
            } catch (Throwable $exception) {
                $results[$dependency->name()] = false;
                $this->logger->warning('Dependency is not ready', [
                    'dependency' => $dependency->name(),
                    'exception' => $exception::class,
                ]);
            }
        }

        return $results;
    }
}
