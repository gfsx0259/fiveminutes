<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\RequestPath;
use App\Service\AdapterContractStore;
use App\Service\AdapterContractValidator;
use App\Service\LeadStore;
use App\Service\StatusListRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Http\Method;
use Yiisoft\Http\Status;

/**
 * Partner URLs are identified by contract path, not HTTP verb.
 * Elnopy polls GET /api/v3/get-leads; Trackbox polls POST /api/pull/customers.
 */
final class PartnerCatchAllAction
{
    public function __invoke(
        ServerRequestInterface $request,
        AdapterContractStore $contracts,
        AcceptLeadAction $acceptLead,
        LeadStatusAction $leadStatus,
        ResponseFactory $responseFactory,
        LoggerInterface $logger,
        LeadStore $leadStore,
        AdapterContractValidator $validator,
        StatusListRenderer $renderer,
    ): ResponseInterface {
        $path = RequestPath::ofRequest($request);
        $method = strtoupper($request->getMethod());

        if (
            $contracts->findByDepositPath($path) !== null
            || $contracts->findByStatusPath($path) !== null
        ) {
            return $leadStatus(
                $responseFactory,
                $leadStore,
                $contracts,
                $validator,
                $renderer,
                $request,
            );
        }

        if ($contracts->findByIngestPath($path) !== null) {
            if ($method !== Method::POST) {
                return $responseFactory->fail(
                    'Use POST to ingest a lead on this path.',
                    httpCode: Status::METHOD_NOT_ALLOWED,
                );
            }

            return $acceptLead(
                $responseFactory,
                $logger,
                $request,
                $leadStore,
                $contracts,
                $validator,
                $renderer,
            );
        }

        return $responseFactory->notFound('No adapter contract for this path.');
    }
}
