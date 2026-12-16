<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class LeadRejectForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Reject reason is required')]
        #[Length(max: 2000, greaterThanMaxMessage: 'Reason must be 2000 characters or fewer')]
        public readonly string $reason = '',
    ) {}

    public function reason(): string
    {
        return trim($this->reason);
    }
}
