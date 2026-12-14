<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\StringValue;

#[FromQuery]
final class ReadReportForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'The start of the period is required', notPassedMessage: 'The start of the period is required')]
        #[StringValue]
        public readonly string $from = '',
        #[StringValue]
        public readonly string $to = '',
        #[In(['country', 'company', 'vertical', 'source', 'model'], message: 'Group must be country, company, vertical, source or model')]
        public readonly string $group = 'country',
        #[In(['partner', 'buyer'], message: 'Role must be partner or buyer')]
        public readonly string $role = 'partner',
        #[StringValue]
        public readonly string $tz = 'UTC',
    ) {}
}
