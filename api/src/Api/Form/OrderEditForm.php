<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Regex;

#[FromBody]
final class OrderEditForm extends AbstractInput
{
    public function __construct(
        #[Integer(
            min: 1,
            skipOnEmpty: true,
            incorrectInputMessage: 'Volume must be a positive whole number',
            notNumberMessage: 'Volume must be a positive whole number',
            lessThanMinMessage: 'Volume must be a positive whole number',
        )]
        public readonly ?int $volume = null,
        #[Regex(pattern: '/^([01]\d|2[0-3]):[0-5]\d$/', message: 'Opening hour must be HH:MM', skipOnEmpty: true)]
        public readonly ?string $opensAt = null,
        #[Regex(pattern: '/^([01]\d|2[0-3]):[0-5]\d$/', message: 'Closing hour must be HH:MM', skipOnEmpty: true)]
        public readonly ?string $closesAt = null,
    ) {}
}
