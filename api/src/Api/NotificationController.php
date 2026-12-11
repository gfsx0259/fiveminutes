<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\NoticeReadForm;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Notice\NoticeDesk;
use App\Context\Team\Seat;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class NotificationController
{
    public function __construct(
        private CurrentUser $currentUser,
        private NoticeDesk $notices,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
    ) {}

    public function index(): ResponseInterface
    {
        try {
            $account = $this->seat()->getAccount();
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($this->notices->present($account));
    }

    public function read(NoticeReadForm $form): ResponseInterface
    {
        try {
            $seat = $this->seat();
            if ($seat->getImpersonator() === null) {
                $this->notices->read($seat->getAccount(), $form->ids());
            }
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($this->notices->present($seat->getAccount()));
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
        if ($exception instanceof NoAccountException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
