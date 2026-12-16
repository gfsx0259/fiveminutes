<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Context\Admin\AdminOnlyException;
use App\Context\Company\CompanyBook;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\User\User;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class ControlReply
{
    public function __construct(
        private CurrentUser $currentUser,
        private RequestProviderInterface $requests,
        private DataResponseFactoryInterface $responses,
        private CompanyBook $companies,
        private CurrentRoute $route,
    ) {}

    public function admin(): User
    {
        return $this->currentUser->requireActor($this->requests->get()->getHeaderLine('Cookie'));
    }

    public function id(string $name = 'id'): string
    {
        return (string) $this->route->getArgument($name);
    }

    /**
     * @param callable(User): array<string, mixed> $body
     */
    public function json(callable $body): ResponseInterface
    {
        try {
            return $this->responses->createResponse($body($this->admin()));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    /**
     * @param callable(User): mixed $change
     */
    public function companies(callable $change): ResponseInterface
    {
        return $this->json(function (User $admin) use ($change): array {
            $change($admin);

            return $this->companies->payload($admin);
        });
    }

    public function failure(Throwable $exception): ResponseInterface
    {
        $status = match (true) {
            $exception instanceof NoSessionException => 401,
            $exception instanceof InvalidArgumentException => 400,
            $exception instanceof AdminOnlyException, $exception instanceof NoAccountException => 403,
            $exception instanceof DomainException && str_ends_with($exception::class, 'MissingException') => 404,
            $exception instanceof DomainException => 409,
            default => throw $exception,
        };
        $message = $exception instanceof NoSessionException ? 'No session' : $exception->getMessage();

        return $this->responses->createResponse(['error' => $message], $status);
    }
}
