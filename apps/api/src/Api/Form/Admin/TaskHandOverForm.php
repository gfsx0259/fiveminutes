<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\Uuid;

#[FromBody]
final class TaskHandOverForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Pick a manager from the list')]
        #[Uuid(message: 'Pick a manager from the list')]
        public readonly string $manager = '',
    ) {}
}
