<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\FundingDetailsForm;
use App\Api\Form\FundsResolveForm;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\User\User;
use App\Context\Wallet\FundsDesk;
use App\Context\Wallet\FundsRequest;
use App\Context\Wallet\WalletNotApprovedException;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class FundsController
{
    public function __construct(
        private CurrentUser $currentUser,
        private FundsDesk $funds,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function index(): ResponseInterface
    {
        try {
            $desk = $this->funds->desk($this->admin());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($desk);
    }

    public function approve(FundsResolveForm $form): ResponseInterface
    {
        return $this->resolve(fn (User $admin): FundsRequest => $this->funds->approveDeposit($admin, $this->id(), $form->amount_cents, $form->note));
    }

    public function paid(FundsResolveForm $form): ResponseInterface
    {
        return $this->resolve(fn (User $admin): FundsRequest => $this->funds->markPaid($admin, $this->id(), $form->reference, $form->note));
    }

    public function reject(FundsResolveForm $form): ResponseInterface
    {
        return $this->resolve(fn (User $admin): FundsRequest => $this->funds->reject($admin, $this->id(), $form->note));
    }

    public function setDetails(FundingDetailsForm $form): ResponseInterface
    {
        try {
            $methods = $this->funds->setFundingDetails($this->admin(), $form->details());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['methods' => $methods]);
    }

    /**
     * @param callable(User): FundsRequest $action
     */
    private function resolve(callable $action): ResponseInterface
    {
        try {
            $admin = $this->admin();
            $action($admin);
            $desk = $this->funds->desk($admin);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($desk);
    }

    private function admin(): User
    {
        return $this->currentUser->requireActor($this->requests->get()->getHeaderLine('Cookie'));
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof WalletNotApprovedException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 409);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
