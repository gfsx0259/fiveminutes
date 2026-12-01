<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Shared\ResponseFactory;
use App\Service\AdapterContractStore;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;

#[OA\Get(
    path: '/v1/adapter-contract',
    description: 'Adapter contracts used to validate incoming leads.',
    responses: [
        new OA\Response(response: '200', description: 'Contract list', content: new OA\JsonContent(ref: '#/components/schemas/SuccessResponse')),
    ]
)]
final class ListAdapterContractsAction
{
    public function __invoke(
        ResponseFactory $responseFactory,
        AdapterContractStore $contracts,
    ): ResponseInterface {
        $items = [];
        foreach ($contracts->all() as $contract) {
            $items[] = $contracts->toArray($contract);
        }

        return $responseFactory->success($items);
    }
}
