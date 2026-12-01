<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\Form\LeadStatusForm;
use App\Service\AdapterContractStore;
use App\Service\LeadStore;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\HydratorAttribute\RouteArgument;

#[OA\Put(
    path: '/v1/leads/{id}/status',
    description: 'Set a partner-facing status on an accepted dummy lead. 422 ingest rejects cannot be updated.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: '#/components/schemas/LeadStatusForm'),
    ),
    responses: [
        new OA\Response(response: '200', description: 'Lead updated', content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse')),
        new OA\Response(response: '404', description: 'Lead missing or rejected at ingest'),
        new OA\Response(response: '422', description: 'Unknown status'),
    ]
)]
final class UpdateLeadStatusAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        LeadStore $leadStore,
        AdapterContractStore $contracts,
        LeadStatusForm $form,
        #[RouteArgument('id')]
        int $id,
    ): ResponseInterface {
        $current = $leadStore->findById($id);
        if ($current === null || ($current['rejection'] ?? null) !== null) {
            return $responseFactory->notFound('Lead not found or was rejected at ingest.');
        }

        $slug = $current['adapter_slug'] ?? null;
        $contract = is_string($slug) && $slug !== '' ? $contracts->find($slug) : null;
        $allowed = $contracts->resolvedStatusValues($contract);

        try {
            $lead = $leadStore->updateStatus($id, $form->status, $allowed);
        } catch (\InvalidArgumentException $exception) {
            return $responseFactory->fail(
                $exception->getMessage(),
                [
                    'allowed' => $allowed,
                ],
                httpCode: Status::UNPROCESSABLE_ENTITY,
            );
        }

        if ($lead === null) {
            return $responseFactory->notFound('Lead not found or was rejected at ingest.');
        }

        return $responseFactory->success($lead);
    }
}
