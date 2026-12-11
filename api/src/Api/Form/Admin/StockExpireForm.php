<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class StockExpireForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Say how old the leads must be', notPassedMessage: 'Say how old the leads must be')]
        #[Integer(
            min: 0,
            max: 100000,
            incorrectInputMessage: 'Hours must be a whole number',
            notNumberMessage: 'Hours must be a whole number',
            lessThanMinMessage: 'Hours cannot be negative',
            greaterThanMaxMessage: 'Hours is too large',
        )]
        public readonly int $olderThanHours = 0,
    ) {}
}
