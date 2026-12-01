<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\RequestPath;
use App\Service\AdapterContractStore;
use App\Service\AdapterContractValidator;
use App\Service\LeadStore;
use App\Service\StatusListRenderer;
use App\Service\StatusPollCursor;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;

#[OA\Get(
    path: '/{status_path}',
    description: 'Partner-shaped status or FTD collection. Extra query/body keys on deposit_path (filter=ftd, type=4) pick the deposit template; only deposited leads are listed. GET or POST — Trackbox polls POST /api/pull/customers. POST with `from` slices like Trackbox nextToken. Query/body `page` (1-based, 2 per page) slices Elnopy-style; omit page for the full list.',
    responses: [
        new OA\Response(response: '200', description: 'Partner-shaped list, no dummy wrapper'),
        new OA\Response(response: '404', description: 'No contract for this path'),
    ]
)]
#[OA\Post(
    path: '/{status_path}',
    description: 'Same as GET {status_path}.',
)]
final class LeadStatusAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        LeadStore $leadStore,
        AdapterContractStore $contracts,
        AdapterContractValidator $validator,
        StatusListRenderer $renderer,
        ServerRequestInterface $request,
    ): ResponseInterface {
        $path = RequestPath::ofRequest($request);
        $match = $contracts->matchPoll($path, RequestPath::paramBag($request));

        if ($match === null) {
            return $responseFactory->notFound('No adapter contract for this status path.');
        }

        $contract = $match['contract'];
        $side = $match['side'];

        $errors = $validator->validate($contract, [], $request, $side);
        if ($errors !== null) {
            return $responseFactory->fail(
                'Adapter contract validation failed.',
                $errors,
                httpCode: Status::UNPROCESSABLE_ENTITY,
            );
        }

        $leads = $side === 'deposit'
            ? $leadStore->forDepositPoll($contract->slug)
            : $leadStore->forStatusPoll($contract->slug);
        $cursor = $this->cursorSlice($request, $leads);
        $template = $side === 'deposit'
            ? ($contract->depositTemplate ?? $contract->statusTemplate)
            : $contract->statusTemplate;
        $body = $renderer->render($template, $cursor['leads']);
        if (is_array($body) && $cursor['paged']) {
            $body['count'] = (string) $cursor['count'];
            if ($cursor['nextToken'] !== null) {
                $body['nextToken'] = $cursor['nextToken'];
            }
        }

        return $responseFactory->raw($body);
    }

    /**
     * @param list<array<string, mixed>> $leads
     * @return array{leads: list<array<string, mixed>>, count: int, nextToken: ?string, paged: bool}
     */
    private function cursorSlice(ServerRequestInterface $request, array $leads): array
    {
        $from = $this->bodyFrom($request);
        if ($from !== null) {
            return StatusPollCursor::slice($leads, $from) + ['paged' => true];
        }

        $page = $this->requestPage($request);
        if ($page !== null) {
            // Slice only — keep the partner template (no count/nextToken overlay).
            return StatusPollCursor::page($leads, $page) + ['paged' => false];
        }

        return ['leads' => $leads, 'count' => count($leads), 'nextToken' => null, 'paged' => false];
    }

    private function requestPage(ServerRequestInterface $request): ?int
    {
        $page = RequestPath::paramBag($request)['page'] ?? null;
        if ($page === null || preg_match('/^\d+$/', $page) !== 1) {
            return null;
        }

        return (int) $page;
    }

    private function bodyFrom(ServerRequestInterface $request): mixed
    {
        if (strtoupper($request->getMethod()) !== 'POST') {
            return null;
        }

        $parsed = $request->getParsedBody();
        if (is_array($parsed) && array_key_exists('from', $parsed)) {
            return $parsed['from'];
        }

        $raw = (string) $request->getBody();
        if ($raw === '') {
            return null;
        }

        $json = json_decode($raw, true);

        return is_array($json) ? ($json['from'] ?? null) : null;
    }
}
