<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\Form\LeadDepositedForm;
use App\Service\LeadStore;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Router\HydratorAttribute\RouteArgument;

#[OA\Put(
    path: '/v1/leads/{id}/deposited',
    description: 'Mark an accepted dummy lead as FTD so the partner deposit poll lists it.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: '#/components/schemas/LeadDepositedForm'),
    ),
    responses: [
        new OA\Response(response: '200', description: 'Lead updated', content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse')),
        new OA\Response(response: '404', description: 'Lead missing or rejected at ingest'),
    ]
)]
final class UpdateLeadDepositedAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        LeadStore $leadStore,
        LeadDepositedForm $form,
        ServerRequestInterface $request,
        #[RouteArgument('id')]
        int $id,
    ): ResponseInterface {
        $current = $leadStore->findById($id);
        if ($current === null || ($current['rejection'] ?? null) !== null) {
            return $responseFactory->notFound('Lead not found or was rejected at ingest.');
        }

        $lead = $leadStore->updateDeposited($id, $this->deposited($form, $request));
        if ($lead === null) {
            return $responseFactory->notFound('Lead not found or was rejected at ingest.');
        }

        return $responseFactory->success($lead);
    }

    private function deposited(LeadDepositedForm $form, ServerRequestInterface $request): bool
    {
        $parsed = $request->getParsedBody();
        if (is_array($parsed) && array_key_exists('deposited', $parsed)) {
            $value = $parsed['deposited'];
            if (is_bool($value)) {
                return $value;
            }
            if (is_int($value) || is_float($value)) {
                return (int) $value === 1;
            }
            if (is_string($value)) {
                return in_array(strtolower(trim($value)), ['1', 'true', 'yes'], true);
            }
        }

        return $form->deposited;
    }
}
