<?php

declare(strict_types=1);

namespace App\Form;

use OpenApi\Attributes as OA;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[OA\Schema(schema: 'LeadStatusForm')]
#[FromBody]
final class LeadStatusForm extends AbstractInput
{
    #[OA\Property(
        example: 'approved',
        description: 'Partner-facing status from the adapter contract status_values list',
    )]
    public string $status = '';
}
