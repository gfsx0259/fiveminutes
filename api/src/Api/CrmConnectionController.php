<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\CrmConnectionForm;
use App\Api\Form\CrmConnectionTestForm;
use App\Api\Form\PostbackSwitchForm;
use App\Context\Crm\CrmAdapter;
use App\Context\Crm\CrmConnection;
use App\Context\Crm\CrmConnectionDesk;
use App\Context\Crm\CrmConnectionMissingException;
use App\Context\Crm\CrmDelivery;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Postback\PostbackRequest;
use App\Context\Team\AccessDeniedException;
use App\Context\Team\Permission;
use App\Context\User\User;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

/**
 * CRM connections of a partner: the list with the adapters to pick from, and the usual edit, pause, delete and test.
 */
final readonly class CrmConnectionController
{
    private const string NOT_PARTNER = 'Only a partner connects a CRM';

    public function __construct(
        private CurrentUser $currentUser,
        private CrmConnectionDesk $desk,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->respond(function (User $account): array {
            $adapters = $this->desk->adapters($account);
            $connections = $this->desk->list($account);

            return [
                'adapters' => array_map(fn (CrmAdapter $adapter): array => $this->adapter($adapter), $adapters),
                'connections' => $connections
                    ->map(fn (CrmConnection $connection): array => $this->connection($connection))
                    ->getValues(),
                'deliveries' => $this->desk->journal($connections->map(static fn (CrmConnection $connection): string => $connection->getId())->getValues(), 30)
                    ->map(fn (CrmDelivery $delivery): array => $this->delivery($delivery))
                    ->getValues(),
                'scopes' => CrmConnection::SCOPES,
            ];
        });
    }

    public function create(CrmConnectionForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'connection' => $this->connection($this->desk->create(
                $account,
                $form->adapter_id,
                $form->name,
                $form->scope,
                $form->values,
                $form->active,
            )),
        ], 201);
    }

    public function update(CrmConnectionForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'connection' => $this->connection($this->desk->update(
                $account,
                $this->id(),
                $form->adapter_id,
                $form->name,
                $form->scope,
                $form->values,
                $form->active,
            )),
        ]);
    }

    public function switch(PostbackSwitchForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'connection' => $this->connection($this->desk->switch($account, $this->id(), $form->active)),
        ]);
    }

    public function delete(): ResponseInterface
    {
        return $this->respond(function (User $account): array {
            $this->desk->delete($account, $this->id());

            return ['deleted' => true];
        });
    }

    public function test(CrmConnectionTestForm $form): ResponseInterface
    {
        return $this->respond(function (User $account) use ($form): array {
            $result = $this->desk->test($account, $this->id(), $form->dry_run);
            $answer = $result['answer'];

            return [
                'request' => $this->request($result['request']),
                'sent' => $result['sent'],
                'status' => $result['status'],
                'body' => $result['body'],
                'error' => $result['error'],
                'durationMs' => $result['durationMs'],
                'answer' => $answer === null ? null : [
                    'accepted' => $answer->accepted,
                    'externalId' => $answer->externalId,
                    'autologin' => $answer->autologin,
                    'error' => $answer->error,
                ],
            ];
        });
    }

    public function pull(): ResponseInterface
    {
        return $this->respond(function (User $account): array {
            $result = $this->desk->pull($account, $this->id());

            return [
                'requests' => $result->requests,
                'rows' => $result->rows,
                'deposits' => $result->deposits,
                'approved' => $result->approved,
                'error' => $result->error,
                'summary' => $result->summary(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function delivery(CrmDelivery $delivery): array
    {
        return [
            'id' => $delivery->id,
            'attempt' => $delivery->attempt,
            'connectionId' => $delivery->connectionId,
            'leadUuid' => $delivery->leadUuid,
            'kind' => $delivery->kind,
            'isTest' => $delivery->isTest,
            'status' => $delivery->status,
            'method' => $delivery->method,
            'url' => $delivery->url,
            'headers' => (object) $delivery->headers,
            'body' => $delivery->body,
            'responseCode' => $delivery->responseCode,
            'responseBody' => $delivery->responseBody,
            'error' => $delivery->error,
            'externalId' => $delivery->externalId,
            'autologin' => $delivery->autologin,
            'durationMs' => $delivery->durationMs,
            'nextAttemptAt' => $delivery->nextAttemptAt?->format(DATE_ATOM),
            'createdAt' => $delivery->createdAt->format(DATE_ATOM),
        ];
    }

    /**
     * What a partner needs to fill a connection in. The schemas stay with the admin.
     *
     * @return array<string, mixed>
     */
    private function adapter(CrmAdapter $adapter): array
    {
        return [
            'id' => $adapter->getId(),
            'slug' => $adapter->getSlug(),
            'name' => $adapter->getName(),
            'fields' => $adapter->getFields(),
            'canPull' => $adapter->getPullSchema() !== null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function connection(CrmConnection $connection): array
    {
        $adapter = $this->desk->adapterOf($connection);

        return [
            'id' => $connection->getId(),
            'adapterId' => $connection->getAdapterId(),
            'adapterName' => $adapter->getName(),
            'adapterSlug' => $adapter->getSlug(),
            'canPull' => $adapter->getPullSchema() !== null && $connection->getScope() !== CrmConnection::SCOPE_CPL,
            'name' => $connection->getName(),
            'scope' => $connection->getScope(),
            'values' => $this->desk->shown($adapter, $connection),
            'active' => $connection->isActive(),
            'createdAt' => $connection->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $connection->getUpdatedAt()->format(DATE_ATOM),
        ];
    }

    /**
     * @return array{method: string, url: string, headers: array<string, string>, body: string}
     */
    private function request(PostbackRequest $request): array
    {
        return ['method' => $request->method, 'url' => $request->url, 'headers' => $request->headers, 'body' => $request->body];
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }

    /**
     * @param callable(User): array<string, mixed> $action
     */
    private function respond(callable $action, int $status = 200): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $seat->authorize(Permission::LeadsManage);

            return $this->responses->createResponse($action($seat->getAccount()), $status);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof NoAccountException || $exception instanceof AccessDeniedException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }
        if ($exception instanceof CrmConnectionMissingException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 404);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], $exception->getMessage() === self::NOT_PARTNER ? 403 : 409);
        }
        if ($exception instanceof RuntimeException && str_contains($exception->getMessage(), 'RIDER_CRM_KEY')) {
            return $this->responses->createResponse(['error' => 'Secret storage is not configured on the server'], 500);
        }

        throw $exception;
    }
}
