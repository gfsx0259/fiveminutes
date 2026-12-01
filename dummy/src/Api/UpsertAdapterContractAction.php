<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\Exception\AdapterContractConflict;
use App\Form\AdapterContractForm;
use App\Service\AdapterContractStore;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\HydratorAttribute\RouteArgument;

#[OA\Put(
    path: '/v1/adapter-contract/{slug}',
    description: 'Register ingest/status/deposit paths, required headers/fields, ingest/status/deposit JSON templates.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: '#/components/schemas/AdapterContractForm'),
    ),
    responses: [
        new OA\Response(response: '200', description: 'Contract saved', content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse')),
    ]
)]
final class UpsertAdapterContractAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        AdapterContractStore $contracts,
        AdapterContractForm $form,
        ServerRequestInterface $request,
        #[RouteArgument('slug')]
        string $slug,
    ): ResponseInterface {
        try {
            $contract = $contracts->upsert(
                $slug,
                $form->required_headers,
                $form->required_fields,
                $form->ingest_path,
                $form->status_path,
                $this->jsonTemplate($request, 'status_template', $form->status_template),
                $this->statusValues($form, $request),
                $this->jsonTemplate($request, 'ingest_template', $form->ingest_template),
                $this->jsonTemplate($request, 'ingest_reject_template', $form->ingest_reject_template),
                $form->deposit_path,
                $this->jsonTemplate($request, 'deposit_template', $form->deposit_template),
            );
        } catch (AdapterContractConflict $exception) {
            return $responseFactory->fail(
                $exception->getMessage(),
                httpCode: Status::UNPROCESSABLE_ENTITY,
            );
        }

        return $responseFactory->success($contracts->toArray($contract));
    }

    /**
     * @param array<string, mixed>|list<mixed>|null $fallback
     * @return array<string, mixed>|list<mixed>|null
     */
    private function jsonTemplate(
        ServerRequestInterface $request,
        string $key,
        ?array $fallback,
    ): ?array {
        $parsed = $request->getParsedBody();
        if (is_array($parsed) && array_key_exists($key, $parsed)) {
            $value = $parsed[$key];
            if ($value === null) {
                return null;
            }
            if (is_array($value)) {
                return $value;
            }
        }

        return $fallback;
    }

    /**
     * @return list<string>
     */
    private function statusValues(AdapterContractForm $form, ServerRequestInterface $request): array
    {
        $parsed = $request->getParsedBody();
        if (is_array($parsed) && array_key_exists('status_values', $parsed) && is_array($parsed['status_values'])) {
            $values = [];
            foreach ($parsed['status_values'] as $value) {
                if (is_string($value) && trim($value) !== '') {
                    $values[] = trim($value);
                }
            }

            return array_values(array_unique($values));
        }

        return $form->status_values;
    }
}
