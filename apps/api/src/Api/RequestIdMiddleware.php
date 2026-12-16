<?php

declare(strict_types=1);

namespace App\Api;

use App\Infrastructure\Log\RequestId;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class RequestIdMiddleware implements MiddlewareInterface
{
    private const string HEADER = 'X-Request-Id';
    private const string PATTERN = '/^[A-Za-z0-9._-]{1,128}$/';

    public function __construct(
        private RequestId $requestId,
        private UuidFactoryInterface $uuids,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $incoming = $request->getHeaderLine(self::HEADER);
        $value = preg_match(self::PATTERN, $incoming) === 1 ? $incoming : $this->uuids->uuid4()->toString();

        $this->requestId->start($value);

        try {
            return $handler->handle($request->withAttribute('requestId', $value))->withHeader(self::HEADER, $value);
        } finally {
            $this->requestId->finish();
        }
    }
}
