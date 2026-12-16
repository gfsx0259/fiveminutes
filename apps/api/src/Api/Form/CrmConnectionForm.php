<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CrmConnectionForm extends AbstractInput
{
    /**
     * @param array<mixed, mixed> $values
     */
    public function __construct(
        #[Required(message: 'Pick a CRM from the list', notPassedMessage: 'Pick a CRM from the list')]
        public readonly string $adapter_id = '',
        #[Length(max: 80)]
        public readonly string $name = '',
        public readonly string $scope = 'all',
        public readonly array $values = [],
        public readonly bool $active = true,
    ) {}
}
