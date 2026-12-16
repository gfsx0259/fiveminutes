<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CompanyCheckForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'The key is required')]
        public readonly string $key = '',
        #[Length(max: 500, greaterThanMaxMessage: 'The note must be 500 characters or fewer')]
        public readonly string $note = '',
    ) {}
}
