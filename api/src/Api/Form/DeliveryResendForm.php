<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Crm\DeliveryDesk;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Count;
use Yiisoft\Validator\Rule\Each;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\StringValue;

#[FromBody]
final class DeliveryResendForm extends AbstractInput
{
    public function __construct(
        /** @var list<string> */
        #[Required(message: 'Pick at least one delivery', notPassedMessage: 'Pick at least one delivery')]
        #[Count(
            min: 1,
            max: DeliveryDesk::MAX_RESEND,
            lessThanMinMessage: 'Pick at least one delivery',
            greaterThanMaxMessage: 'Resend at most 50 deliveries at once',
        )]
        #[Each([new StringValue()])]
        public readonly array $ids = [],
    ) {}
}
