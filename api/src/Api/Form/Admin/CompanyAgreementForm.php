<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CompanyAgreementForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Write the agreement first')]
        #[Length(max: 4000, greaterThanMaxMessage: 'The agreement must be 4000 characters or fewer')]
        public readonly string $text = '',
    ) {}
}
