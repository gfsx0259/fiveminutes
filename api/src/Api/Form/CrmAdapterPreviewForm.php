<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[FromBody]
final class CrmAdapterPreviewForm extends AbstractInput
{
    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push_schema
     * @param array<mixed, mixed>|null $pull_schema
     * @param array<string, string> $values
     * @param array{status?: mixed, body?: mixed}|null $answer
     */
    public function __construct(
        public readonly array $fields = [],
        public readonly array $push_schema = [],
        public readonly ?array $pull_schema = null,
        public readonly array $values = [],
        public readonly ?array $answer = null,
    ) {}
}
