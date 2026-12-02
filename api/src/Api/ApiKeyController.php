<?php

declare(strict_types=1);

namespace App\Api;

use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\User\BuyerKey;
use App\Context\User\NotBuyerException;
use App\Context\Team\AccessDeniedException;
use App\Context\Team\NotTeamLeadException;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\User\UserRole;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class ApiKeyController
{
    public function __construct(
        private CurrentUser $currentUser,
        private BuyerKey $keys,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
    ) {}

    public function show(): ResponseInterface
    {
        try {
            $user = $this->buyer()->getAccount();
        } catch (NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        } catch (NoAccountException | NotBuyerException | AccessDeniedException | NotTeamLeadException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        return $this->responses->createResponse(['apiKey' => $user->apiKey()]);
    }

    public function create(): ResponseInterface
    {
        try {
            $seat = $this->buyer();
            if ($seat->unitId() !== null) {
                throw new NotTeamLeadException('The API key is shared by the whole account, ask the account owner to reissue it');
            }
            $key = $this->keys->issue($seat->getAccount());
        } catch (NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        } catch (NoAccountException | NotBuyerException | AccessDeniedException | NotTeamLeadException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        return $this->responses->createResponse(['apiKey' => $key->value()]);
    }

    private function buyer(): Seat
    {
        $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
        if ($seat->getAccount()->getRole() !== UserRole::Buyer) {
            throw new NotBuyerException();
        }
        $seat->authorize(Permission::IntegrationManage);

        return $seat;
    }
}
