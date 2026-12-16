<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[FromBody]
final class PostbackSwitchForm extends AbstractInput
{
    public function __construct(
        public readonly bool $active = true,
    ) {}
}
