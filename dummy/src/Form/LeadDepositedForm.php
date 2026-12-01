<?php

declare(strict_types=1);

namespace App\Form;

use OpenApi\Attributes as OA;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[OA\Schema(schema: 'LeadDepositedForm')]
#[FromBody]
final class LeadDepositedForm extends AbstractInput
{
    #[OA\Property(
        description: 'Whether this lead is returned on the partner deposit/FTD poll',
        example: true,
    )]
    public bool $deposited = false;
}
