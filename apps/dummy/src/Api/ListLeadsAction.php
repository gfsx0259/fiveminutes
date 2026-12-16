<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\Service\LeadStore;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;

#[OA\Get(
    path: '/leads',
    description: 'All stored leads for the admin UI, including created_at.',
    responses: [
        new OA\Response(response: '200', description: 'Lead list', content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse')),
    ]
)]
final class ListLeadsAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        LeadStore $leadStore,
    ): ResponseInterface {
        return $responseFactory->success($leadStore->all());
    }
}
