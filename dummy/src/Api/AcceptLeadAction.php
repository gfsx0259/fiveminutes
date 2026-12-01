<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\RequestPath;
use App\Service\AdapterContractStore;
use App\Service\AdapterContractValidator;
use App\Service\LeadStore;
use App\Service\StatusListRenderer;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Http\Status;

#[OA\Post(
    path: '/{ingest_path}',
    description: 'Accept a lead. Contract is resolved by ingest_path. Response is ingest_template (response_spec), not the dummy {status,data} wrapper. Query reject=1 or header X-Dummy-Reject returns ingest_reject_template.',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(type: 'object'),
    ),
    responses: [
        new OA\Response(response: '200', description: 'Partner-shaped ingest body'),
        new OA\Response(response: '422', description: 'Contract validation failed', content: new OA\JsonContent(ref: '#/components/schemas/BadResponse')),
    ]
)]
final class AcceptLeadAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        LoggerInterface $logger,
        ServerRequestInterface $request,
        LeadStore $leadStore,
        AdapterContractStore $contracts,
        AdapterContractValidator $validator,
        StatusListRenderer $renderer,
    ): ResponseInterface {
        $path = RequestPath::ofRequest($request);
        $contract = $contracts->findByIngestPath($path);
        if ($contract === null) {
            return $responseFactory->notFound('No adapter contract for this ingest path.');
        }

        $payload = $this->body($request);
        $errors = $validator->validate($contract, $payload, $request, 'ingest');
        $reject = $this->wantsReject($request);

        $externalId = (string) ($payload['public_id'] ?? $payload['lead_id'] ?? $request->getHeaderLine('Svix-Id'));
        if ($externalId === '') {
            $externalId = bin2hex(random_bytes(8));
        }

        unset($payload['public_id']);
        $lead = $leadStore->upsert(
            $externalId,
            $payload,
            $this->headers($request),
            $contract->slug,
            $this->requestTarget($request),
            $errors === null && !$reject ? LeadStore::STATUS_NEW : LeadStore::STATUS_REJECTED,
            $errors ?? ($reject ? ['dummy' => 'reject'] : null),
        );

        if ($errors !== null) {
            $logger->info('Rejected dummy lead', $lead);

            return $responseFactory->fail(
                'Adapter contract validation failed.',
                $errors,
                httpCode: Status::UNPROCESSABLE_ENTITY,
            );
        }

        $logger->info('Accepted dummy lead', $lead);

        if ($reject && $contract->ingestRejectTemplate === null) {
            return $responseFactory->fail(
                'rejected by dummy',
                httpCode: Status::UNPROCESSABLE_ENTITY,
            );
        }

        $template = $reject ? $contract->ingestRejectTemplate : $contract->ingestTemplate;
        $body = $renderer->renderOne($template, $this->leadBag($lead, $payload));

        return $responseFactory->raw($body);
    }

    /**
     * @param array<string, mixed> $lead
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function leadBag(array $lead, array $payload): array
    {
        return [
            ...$payload,
            ...$lead,
            'login_url' => 'https://dummy.local/login/' . $lead['id'],
        ];
    }

    private function wantsReject(ServerRequestInterface $request): bool
    {
        if (trim($request->getHeaderLine('X-Dummy-Reject')) !== '') {
            return true;
        }

        $value = $request->getQueryParams()['reject'] ?? null;
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (!is_scalar($value)) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes'], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function body(ServerRequestInterface $request): array
    {
        $parsed = $request->getParsedBody();
        if (is_array($parsed)) {
            return $parsed;
        }

        $decoded = json_decode((string) $request->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, string>
     */
    private function headers(ServerRequestInterface $request): array
    {
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[$name] = implode(', ', $values);
        }

        return $headers;
    }

    private function requestTarget(ServerRequestInterface $request): string
    {
        $target = $request->getRequestTarget();
        if ($target !== '' && $target !== '*') {
            return $target;
        }

        $uri = $request->getUri();
        $path = $uri->getPath();
        $query = $uri->getQuery();

        return $query === '' ? $path : $path . '?' . $query;
    }
}
