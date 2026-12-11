<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CompanyReasonForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Write the reason')]
        #[Length(min: 5, max: 500, lessThanMinMessage: 'Write the reason in at least 5 characters', greaterThanMaxMessage: 'The reason must be 500 characters or fewer')]
        public readonly string $reason = '',
    ) {}
}
