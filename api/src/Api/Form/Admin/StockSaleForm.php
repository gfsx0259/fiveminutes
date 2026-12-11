<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\BooleanValue;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class StockSaleForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Say whether the lot is on sale', notPassedMessage: 'Say whether the lot is on sale')]
        #[BooleanValue(message: 'On sale must be true or false')]
        public readonly bool $onSale = true,
    ) {}
}
