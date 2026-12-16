<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CrmAdapterForm extends AbstractInput
{
    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push_schema
     * @param array<mixed, mixed>|null $pull_schema
     */
    public function __construct(
        #[Required(message: 'Slug is required', notPassedMessage: 'Slug is required')]
        #[Length(max: 64)]
        public readonly string $slug = '',
        #[Required(message: 'Name is required', notPassedMessage: 'Name is required')]
        #[Length(max: 80)]
        public readonly string $name = '',
        public readonly array $fields = [],
        public readonly array $push_schema = [],
        public readonly ?array $pull_schema = null,
        public readonly bool $active = true,
    ) {}
}
