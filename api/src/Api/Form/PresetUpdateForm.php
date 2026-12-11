<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class PresetUpdateForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Price is required', notPassedMessage: 'Price is required')]
        #[Integer(
            min: 1,
            incorrectInputMessage: 'Price must be a positive amount in cents',
            notNumberMessage: 'Price must be a positive amount in cents',
            lessThanMinMessage: 'Price must be a positive amount in cents',
        )]
        public readonly int $basePriceCents = 0,
        #[Required(message: 'CR is required', notPassedMessage: 'CR is required')]
        #[Integer(
            min: 0,
            max: 100,
            incorrectInputMessage: 'CR must be a whole number from 0 to 100',
            notNumberMessage: 'CR must be a whole number from 0 to 100',
            lessThanMinMessage: 'CR must be a whole number from 0 to 100',
            greaterThanMaxMessage: 'CR must be a whole number from 0 to 100',
        )]
        public readonly int $cr = 0,
    ) {}
}
