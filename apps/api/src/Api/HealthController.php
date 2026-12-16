<?php

declare(strict_types=1);

namespace App\Api;

use App\Infrastructure\Health\Readiness;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;

final readonly class HealthController
{
    public function __construct(
        private DataResponseFactoryInterface $responses,
        private Readiness $readiness,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->responses->createResponse(['status' => 'ok']);
    }

    public function ready(): ResponseInterface
    {
        $results = $this->readiness->run();
        $failed = array_keys(array_filter($results, static fn (bool $up): bool => !$up));

        $checks = array_map(static fn (bool $up): string => $up ? 'ok' : 'failed', $results);

        if ($failed === []) {
            return $this->responses->createResponse(['status' => 'ok', 'checks' => $checks]);
        }

        return $this->responses->createResponse(['status' => 'unavailable', 'failed' => $failed, 'checks' => $checks], 503);
    }
}
