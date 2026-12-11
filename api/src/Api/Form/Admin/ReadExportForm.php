<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Integer;

#[FromBody]
final class ReadExportForm extends AbstractInput
{
    public function __construct(
        #[In(['transactions', 'activity', 'deliveries'], message: 'Choose transactions, activity or deliveries')]
        public readonly string $what = '',
        #[Integer(
            min: 0,
            max: 10000000,
            incorrectInputMessage: 'Rows must be a whole number',
            notNumberMessage: 'Rows must be a whole number',
            lessThanMinMessage: 'Rows cannot be negative',
            greaterThanMaxMessage: 'Rows is too large',
        )]
        public readonly int $rows = 0,
    ) {}
}
