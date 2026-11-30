<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\Length;

#[FromBody]
final class PostbackForm extends AbstractInput
{
    /**
     * @param array<mixed, mixed> $headers
     * @param array<mixed, mixed> $filters
     */
    public function __construct(
        #[Required(message: 'Name is required', notPassedMessage: 'Name is required')]
        #[Length(max: 80)]
        public readonly string $name = '',
        #[Required(message: 'Event is required', notPassedMessage: 'Event is required')]
        public readonly string $event = '',
        public readonly string $method = 'POST',
        #[Required(message: 'URL is required', notPassedMessage: 'URL is required')]
        #[Length(max: 2000)]
        public readonly string $url = '',
        public readonly array $headers = [],
        #[Length(max: 10000)]
        public readonly string $body = '',
        public readonly array $filters = [],
        public readonly bool $active = true,
    ) {}

    /**
     * @return array<string, string>
     */
    public function headerMap(): array
    {
        $map = [];
        foreach ($this->headers as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $value = is_string($row['value'] ?? null) ? $row['value'] : '';
            if ($name !== '') {
                $map[$name] = $value;
            }
        }

        return $map;
    }
}
