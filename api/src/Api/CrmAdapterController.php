<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\CrmAdapterForm;
use App\Api\Form\CrmAdapterPreviewForm;
use App\Context\Crm\CrmAdapter;
use App\Context\Crm\CrmAdapterDesk;
use App\Context\Crm\CrmAdapterMissingException;
use App\Context\Crm\CrmAdapterSchema;
use App\Context\Crm\CrmLeadValues;
use App\Context\Crm\CrmTemplate;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Postback\PostbackRequest;
use App\Context\User\User;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class CrmAdapterController
{
    public function __construct(
        private CurrentUser $currentUser,
        private CrmAdapterDesk $desk,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->respond(fn (User $admin): array => [
            'adapters' => $this->desk->list($admin)
                ->map(fn (CrmAdapter $adapter): array => $this->adapter($adapter))
                ->getValues(),
            'catalog' => [
                'leadNames' => CrmLeadValues::NAMES,
                'filters' => CrmTemplate::FILTERS,
                'encodings' => CrmAdapterSchema::ENCODINGS,
                'methods' => CrmAdapterSchema::METHODS,
                'matches' => CrmAdapterSchema::MATCHES,
                'sampleLead' => CrmLeadValues::sample(),
            ],
        ]);
    }

    public function create(CrmAdapterForm $form): ResponseInterface
    {
        return $this->respond(fn (User $admin): array => [
            'adapter' => $this->adapter($this->desk->create(
                $admin,
                $form->slug,
                $form->name,
                $form->fields,
                $form->push_schema,
                $form->pull_schema,
                $form->active,
            )),
        ], 201);
    }

    public function update(CrmAdapterForm $form): ResponseInterface
    {
        return $this->respond(fn (User $admin): array => [
            'adapter' => $this->adapter($this->desk->update(
                $admin,
                $this->id(),
                $form->slug,
                $form->name,
                $form->fields,
                $form->push_schema,
                $form->pull_schema,
                $form->active,
            )),
        ]);
    }

    public function delete(): ResponseInterface
    {
        return $this->respond(function (User $admin): array {
            $this->desk->delete($admin, $this->id());

            return ['deleted' => true];
        });
    }

    public function preview(CrmAdapterPreviewForm $form): ResponseInterface
    {
        return $this->respond(function (User $admin) use ($form): array {
            $preview = $this->desk->preview($admin, $form->fields, $form->push_schema, $form->pull_schema, $form->values);
            foreach (['push', 'pull'] as $part) {
                if (($preview[$part] ?? null) instanceof PostbackRequest) {
                    $preview[$part] = $this->request($preview[$part]);
                }
            }

            return $preview;
        });
    }

    public function test(CrmAdapterPreviewForm $form): ResponseInterface
    {
        return $this->respond(function (User $admin) use ($form): array {
            $result = $this->desk->test($admin, $form->fields, $form->push_schema, $form->pull_schema, $form->values);
            $answer = $result['answer'];

            return [
                'request' => $this->request($result['request']),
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

    /**
     * @return array<string, mixed>
     */
    private function adapter(CrmAdapter $adapter): array
    {
        return [
            'id' => $adapter->getId(),
            'slug' => $adapter->getSlug(),
            'name' => $adapter->getName(),
            'fields' => $adapter->getFields(),
            'pushSchema' => $adapter->getPushSchema(),
            'pullSchema' => $adapter->getPullSchema(),
            'active' => $adapter->isActive(),
            'createdAt' => $adapter->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $adapter->getUpdatedAt()->format(DATE_ATOM),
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
            $admin = $this->currentUser->requireActor($this->requests->get()->getHeaderLine('Cookie'));

            return $this->responses->createResponse($action($admin), $status);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof NoAccountException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }
        if ($exception instanceof CrmAdapterMissingException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 404);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], $exception->getMessage() === 'Only an admin keeps adapters' ? 403 : 409);
        }

        throw $exception;
    }
}
