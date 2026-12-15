<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class TaskFinishForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Write what was done')]
        #[Length(max: 1000, greaterThanMaxMessage: 'The note must be 1000 characters or fewer')]
        public readonly string $note = '',
    ) {}
}
