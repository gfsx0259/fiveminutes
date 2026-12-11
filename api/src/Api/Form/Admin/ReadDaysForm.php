<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\StringValue;

#[FromQuery]
final class ReadDaysForm extends AbstractInput
{
    public function __construct(
        #[Integer(
            min: 1,
            max: 120,
            incorrectInputMessage: 'Days must be a whole number',
            notNumberMessage: 'Days must be a whole number',
            lessThanMinMessage: 'Days must be at least 1',
            greaterThanMaxMessage: 'Days must be at most 120',
        )]
        public readonly int $days = 60,
        #[StringValue]
        public readonly string $tz = 'UTC',
    ) {}
}
