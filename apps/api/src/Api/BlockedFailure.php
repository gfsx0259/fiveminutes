<?php

declare(strict_types=1);

namespace App\Api;

use App\Context\User\AccountBlockedException;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;

final readonly class BlockedFailure
{
    public function __construct(
        private DataResponseFactoryInterface $responses,
    ) {}

    public function __invoke(AccountBlockedException $exception): ResponseInterface
    {
        return $this->responses->createResponse(['error' => $exception->getMessage(), 'blocked' => true], 403);
    }
}
