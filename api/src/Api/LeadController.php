<?php

declare(strict_types=1);

namespace App\Api;

use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Api\Form\LeadBulkSelectionForm;
use App\Api\Form\LeadListForm;
use App\Api\Form\LeadRejectForm;
use App\Context\Lead\Intake;
use App\Context\Lead\LeadBulkDesk;
use App\Context\Lead\LeadConversionDesk;
use App\Context\Lead\LeadCsv;
use App\Context\Lead\LeadJournal;
use App\Context\Lead\LeadRejectedException;
use App\Context\Lead\LeadStateException;
use App\Context\Lead\UnknownApiKeyException;
use App\Context\Team\Permission;
use App\Context\User\AccountBlockedException;
use App\Context\User\AccountPausedException;
use App\Context\User\NotBuyerException;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UploadedFileInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class LeadController
{
    public function __construct(
        private Intake $intake,
        private LeadJournal $journal,
        private LeadConversionDesk $conversions,
        private LeadBulkDesk $bulk,
        private CurrentUser $currentUser,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function create(): ResponseInterface
    {
        $token = $this->bearer();
        $body = $this->requests->get()->getParsedBody();

        try {
            $lead = $this->intake->accept($token, is_array($body) ? $body : []);
        } catch (UnknownApiKeyException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 401);
        } catch (NotBuyerException | AccountPausedException | AccountBlockedException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        } catch (LeadRejectedException $exception) {
            return $this->responses->createResponse(['errors' => $exception->errors()], 400);
        }

        return $this->responses->createResponse([
            'uuid' => $lead->getUuid(),
        ]);
    }

    /**
     * Postback: the same lead as POST /v1/lead, passed as query parameters. The key may be the
     * `api_key` parameter because a postback URL cannot carry headers.
     */
    public function postback(): ResponseInterface
    {
        $query = $this->requests->get()->getQueryParams();
        $token = $this->bearer();
        if ($token === '' && isset($query['api_key']) && is_string($query['api_key'])) {
            $token = trim($query['api_key']);
        }
        unset($query['api_key']);
        // An unencoded "+" in a URL arrives as a space, so a bare international number gets its plus back.
        if (isset($query['phone']) && is_string($query['phone']) && preg_match('/^[1-9]\d{7,14}$/', trim($query['phone'])) === 1) {
            $query['phone'] = '+' . trim($query['phone']);
        }

        try {
            $lead = $this->intake->accept($token, $query);
        } catch (UnknownApiKeyException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 401);
        } catch (NotBuyerException | AccountPausedException | AccountBlockedException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        } catch (LeadRejectedException $exception) {
            return $this->responses->createResponse(['errors' => $exception->errors()], 400);
        }

        return $this->responses->createResponse(['uuid' => $lead->getUuid()]);
    }

    /**
     * Many leads in one UTF-8 CSV: a multipart `file` field or a raw text/csv body.
     */
    public function importCsv(): ResponseInterface
    {
        $request = $this->requests->get();
        $file = $request->getUploadedFiles()['file'] ?? null;
        $csv = $file instanceof UploadedFileInterface
            ? ($file->getError() === UPLOAD_ERR_OK ? (string) $file->getStream() : null)
            : (string) $request->getBody();

        if ($csv === null || $csv === '') {
            return $this->responses->createResponse(['errors' => ['file' => 'The file is empty']], 400);
        }

        try {
            $result = $this->intake->acceptMany($this->bearer(), LeadCsv::rows($csv));
        } catch (UnknownApiKeyException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 401);
        } catch (NotBuyerException | AccountPausedException | AccountBlockedException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        } catch (LeadRejectedException $exception) {
            return $this->responses->createResponse(['errors' => $exception->errors()], 400);
        }

        return $this->responses->createResponse($result);
    }

    public function index(LeadListForm $form): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
        } catch (NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        } catch (NoAccountException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        if ($form->paged()) {
            return $this->responses->createResponse($this->journal->pageForSeat($seat, $form->query(), $form->partner(), $form->affiliate()));
        }

        return $this->responses->createResponse([
            'leads' => $this->journal->forSeat($seat),
        ]);
    }

    public function show(): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
        } catch (NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        } catch (NoAccountException $exception) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        $uuid = (string) $this->route->getArgument('uuid');
        $lead = $this->journal->oneForSeat($seat, $uuid);
        if ($lead === null) {
            return $this->responses->createResponse(['error' => 'Lead not found'], 404);
        }

        return $this->responses->createResponse(['lead' => $lead]);
    }

    public function bulkCancelInject(LeadBulkSelectionForm $form): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $result = $this->bulk->cancelInject($seat, $form->selection());
        } catch (Throwable $exception) {
            return $this->conversionFailure($exception);
        }

        return $this->responses->createResponse($result);
    }

    public function bulkHideStock(LeadBulkSelectionForm $form): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $result = $this->bulk->hideFromStock($seat, $form->selection());
        } catch (Throwable $exception) {
            return $this->conversionFailure($exception);
        }

        return $this->responses->createResponse($result);
    }

    public function approve(): ResponseInterface
    {
        return $this->convert(fn ($user, $uuid) => $this->conversions->approve($user, $uuid));
    }

    public function reject(LeadRejectForm $form): ResponseInterface
    {
        return $this->convert(fn ($user, $uuid) => $this->conversions->reject($user, $uuid, $form->reason()));
    }

    public function reopen(): ResponseInterface
    {
        return $this->convert(fn ($user, $uuid) => $this->conversions->reopen($user, $uuid));
    }

    private function bearer(): string
    {
        $header = $this->requests->get()->getHeaderLine('Authorization');

        return str_starts_with($header, 'Bearer ') ? trim(substr($header, 7)) : '';
    }

    /**
     * @param callable(\App\Context\User\User, string): \App\Context\Lead\Lead $action
     */
    private function convert(callable $action): ResponseInterface
    {
        try {
            $seat = $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
            $seat->authorize(Permission::LeadsManage);
            $uuid = (string) $this->route->getArgument('uuid');
            if ($this->journal->oneForSeat($seat, $uuid) === null) {
                return $this->responses->createResponse(['error' => 'Lead not found'], 404);
            }
            $lead = $action($seat->getAccount(), $uuid);
        } catch (Throwable $exception) {
            return $this->conversionFailure($exception);
        }

        return $this->responses->createResponse([
            'lead' => $this->journal->oneForSeat($seat, $lead->getUuid()),
        ]);
    }

    private function conversionFailure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof LeadStateException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 409);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
