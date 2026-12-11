<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminOnlyException;
use App\Context\Admin\AdminRole;
use App\Context\Company\CompanyBook;
use App\Context\Company\CompanyMissingException;
use App\Context\Company\ManagerMissingException;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Team\MemberMissingException;
use App\Context\User\AccountBlockedException;
use App\Context\User\User;
use DomainException;
use InvalidArgumentException;
use Ory\Client\ApiException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class CompanyAnswers
{
    public function __construct(
        private CurrentUser $currentUser,
        private AdminGate $gate,
        private CompanyBook $book,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
    ) {}

    public function show(): ResponseInterface
    {
        return $this->run(fn (User $admin): ?string => null);
    }

    /**
     * @param callable(User): ?string $action returns the front id of the company it touched
     */
    public function run(callable $action, AdminRole ...$anyOf): ResponseInterface
    {
        try {
            $admin = $this->gate->require($this->currentUser->requireActor($this->requests->get()->getHeaderLine('Cookie')), ...$anyOf);
            $affected = $action($admin);
            $body = $this->book->payload($admin);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($affected === null ? $body : ['affected' => $affected, ...$body]);
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        $answer = match (true) {
            $exception instanceof NoSessionException => [401, 'No session'],
            $exception instanceof NoAccountException, $exception instanceof AdminOnlyException, $exception instanceof AccountBlockedException => [403, $exception->getMessage()],
            $exception instanceof CompanyMissingException, $exception instanceof MemberMissingException, $exception instanceof ManagerMissingException => [404, $exception->getMessage()],
            $exception instanceof InvalidArgumentException => [400, $exception->getMessage()],
            $exception instanceof ApiException => [502, 'The sign-in service did not answer, try again'],
            $exception instanceof DomainException => [409, $exception->getMessage()],
            default => throw $exception,
        };

        return $this->responses->createResponse(['error' => $answer[1]], $answer[0]);
    }
}
