<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[FromBody]
final class PostbackTestForm extends AbstractInput
{
    public function __construct(
        public readonly string $lead_uuid = '',
        public readonly bool $dry_run = false,
    ) {}
}
