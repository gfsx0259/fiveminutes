<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CompanyStatusForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Choose a status')]
        #[In(['active', 'paused', 'blocked'], message: 'Status must be active, paused or blocked')]
        public readonly string $status = '',
        #[Length(max: 400, greaterThanMaxMessage: 'The reason must be 400 characters or fewer')]
        public readonly string $reason = '',
    ) {}
}
