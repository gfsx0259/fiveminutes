<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\FundsDepositForm;
use App\Api\Form\FundsWithdrawForm;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Wallet\InsufficientBalanceException;
use App\Context\Wallet\FundsDesk;
use App\Context\Wallet\FundsRequest;
use App\Context\Wallet\WalletHistory;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class WalletController
{
    public function __construct(
        private CurrentUser $currentUser,
        private FundsDesk $funds,
        private WalletHistory $history,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function transactions(): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $seat->authorize(Permission::WalletView);
            if ($seat->unitId() !== null) {
                throw new DomainException('The account wallet is kept above your team, your team numbers are on the Team page');
            }
            $transactions = $this->history->forUser($seat->getAccount());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['transactions' => $transactions]);
    }

    public function funds(): ResponseInterface
    {
        try {
            $overview = $this->funds->cabinet($this->seat());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($overview);
    }

    public function deposit(FundsDepositForm $form): ResponseInterface
    {
        return $this->change(fn (Seat $seat) => $this->funds->requestDeposit($seat, $form->amount_cents, $form->method(), $form->reference, $form->comment, $form->sender));
    }

    public function withdraw(FundsWithdrawForm $form): ResponseInterface
    {
        return $this->change(fn (Seat $seat) => $this->funds->requestWithdrawal($seat, $form->amount_cents, $form->method(), $form->destination, $form->comment));
    }

    public function cancel(): ResponseInterface
    {
        return $this->change(fn (Seat $seat) => $this->funds->cancel($seat, (string) $this->route->getArgument('id')));
    }

    /**
     * @param callable(Seat): FundsRequest $action
     */
    private function change(callable $action): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $request = $action($seat);
            $overview = $this->funds->cabinet($seat);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['request' => $this->funds->present($request), ...$overview]);
    }

    private function seat(): Seat
    {
        return $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof InsufficientBalanceException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}