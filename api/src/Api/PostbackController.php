<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\PostbackForm;
use App\Api\Form\PostbackSwitchForm;
use App\Api\Form\PostbackTestForm;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Postback\PostbackCatalog;
use App\Context\Postback\PostbackDesk;
use App\Context\Postback\PostbackContactsForbiddenException;
use App\Context\Postback\PostbackMissingException;
use App\Context\Postback\PostbackView;
use App\Context\Team\AccessDeniedException;
use App\Context\Team\Permission;
use App\Context\User\User;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class PostbackController
{
    public function __construct(
        private CurrentUser $currentUser,
        private PostbackDesk $desk,
        private PostbackCatalog $catalog,
        private PostbackView $view,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->respond(function (User $account): array {
            $postbacks = $this->desk->list($account);
            $deliveries = $this->desk->recent($postbacks, 30);

            return [
                'catalog' => $this->catalog->describe($account->getRole()),
                'postbacks' => $this->view->list($postbacks, $deliveries, $this->desk->tally($postbacks)),
                'deliveries' => $deliveries->map(fn ($delivery): array => $this->view->delivery($delivery))->getValues(),
            ];
        });
    }

    public function create(PostbackForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'postback' => $this->view->postback($this->desk->create(
                $account,
                $form->name,
                $form->event,
                $form->method,
                $form->url,
                $form->headerMap(),
                $form->body,
                $form->filters,
                $form->active,
            )),
        ], 201);
    }

    public function update(PostbackForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'postback' => $this->view->postback($this->desk->update(
                $account,
                $this->id(),
                $form->name,
                $form->event,
                $form->method,
                $form->url,
                $form->headerMap(),
                $form->body,
                $form->filters,
                $form->active,
            )),
        ]);
    }

    public function switch(PostbackSwitchForm $form): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'postback' => $this->view->postback($this->desk->switch($account, $this->id(), $form->active)),
        ]);
    }

    public function delete(): ResponseInterface
    {
        return $this->respond(function (User $account): array {
            $this->desk->delete($account, $this->id());

            return ['deleted' => true];
        });
    }

    public function test(PostbackTestForm $form): ResponseInterface
    {
        return $this->respond(function (User $account, bool $contacts) use ($form): array {
            $lead = $form->lead_uuid === '' ? null : $form->lead_uuid;
            if ($form->dry_run) {
                return ['request' => $this->view->request($this->desk->preview($account, $this->id(), $lead, $contacts))];
            }

            return ['delivery' => $this->view->delivery($this->desk->test($account, $this->id(), $lead, $contacts))];
        });
    }

    public function resend(): ResponseInterface
    {
        return $this->respond(fn (User $account): array => [
            'delivery' => $this->view->delivery($this->desk->resend($account, (string) $this->route->getArgument('delivery'))),
        ], 201);
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }

    /**
     * @param callable(User, bool): array<string, mixed> $action
     */
    private function respond(callable $action, int $status = 200): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $seat->authorize(Permission::LeadsManage);

            return $this->responses->createResponse($action($seat->getAccount(), $seat->can(Permission::LeadsView)), $status);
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
        if ($exception instanceof PostbackContactsForbiddenException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }
        if ($exception instanceof PostbackMissingException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 404);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 409);
        }

        throw $exception;
    }
}
