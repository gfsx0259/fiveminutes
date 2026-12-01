<?php

declare(strict_types=1);

namespace App\Api\Shared;

use OpenApi\Attributes as OA;

#[OA\Info(version: '1.0', title: 'tracking-dummy API')]
#[OA\Schema(schema: 'Response')]
#[OA\Schema(
    schema: 'SuccessResponse',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Response'),
        new OA\Schema(properties: [
            new OA\Property(property: 'status', example: 'success'),
            new OA\Property(property: 'data', example: null),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'BadResponse',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Response'),
        new OA\Schema(properties: [
            new OA\Property(property: 'status', example: 'failed'),
            new OA\Property(property: 'error_message', example: 'Bad Request'),
            new OA\Property(property: 'error_code', example: '400', nullable: true),
            new OA\Property(property: 'data', example: null),
        ]),
    ]
)]
#[OA\Schema(
    schema: 'ConflictResponse',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/Response'),
        new OA\Schema(properties: [
            new OA\Property(property: 'status', example: 'failed'),
            new OA\Property(property: 'error_message', example: 'Duplicate'),
            new OA\Property(
                property: 'error_data',
                properties: [
                    new OA\Property(property: 'external_id', example: '11111111-1111-1111-1111-111111111111'),
                ],
                type: 'object',
            ),
        ]),
    ]
)]
class Schemas {}
