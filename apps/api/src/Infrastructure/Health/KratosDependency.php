<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use GuzzleHttp\ClientInterface;

final readonly class KratosDependency implements Dependency
{
    public function __construct(
        private ClientInterface $http,
        private string $publicUrl,
    ) {}

    public function name(): string
    {
        return 'kratos';
    }

    public function check(): void
    {
        $response = $this->http->request('GET', rtrim($this->publicUrl, '/') . '/health/ready');

        if ($response->getStatusCode() !== 200) {
            throw new DependencyException('Kratos is not ready');
        }
    }
}
