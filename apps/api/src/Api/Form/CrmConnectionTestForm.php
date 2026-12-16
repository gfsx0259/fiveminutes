<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[FromBody]
final class CrmConnectionTestForm extends AbstractInput
{
    public function __construct(
        public readonly bool $dry_run = false,
    ) {}
}
