<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\ProfileForm;
use App\Context\Account\ProfileDesk;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Team\Seat;
use DomainException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class ProfileController
{
    public function __construct(
        private CurrentUser $currentUser,
        private ProfileDesk $profile,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
    ) {}

    public function show(): ResponseInterface
    {
        try {
            $body = $this->profile->present($this->seat());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($body);
    }

    public function update(ProfileForm $form): ResponseInterface
    {
        try {
            $body = $this->profile->save($this->seat(), $form->name, $form->timezone, $form->mail());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($body);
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
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
