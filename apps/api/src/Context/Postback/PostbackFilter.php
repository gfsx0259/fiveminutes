<?php

declare(strict_types=1);

namespace App\Context\Postback;

use InvalidArgumentException;

final readonly class PostbackFilter
{
    public const array FIELDS = [
        'lead.country_code',
        'lead.vertical',
        'lead.traffic_source',
        'lead.gender',
        'lead.status',
        'lead.deposit',
    ];

    private const array OPERATORS = ['eq', 'ne', 'in'];

    public function __construct(
        private string $field,
        private string $operator,
        private string $value,
    ) {
        if (!in_array($this->field, self::FIELDS, true)) {
            throw new InvalidArgumentException('Filter field is not supported: ' . $this->field);
        }
        if (!in_array($this->operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException('Filter operator must be eq, ne or in');
        }
        if (trim($this->value) === '') {
            throw new InvalidArgumentException('Filter value is required');
        }
    }

    public function matches(PostbackPayload $payload): bool
    {
        $actual = strtolower($payload->get($this->field));
        $expected = array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $this->value),
        );

        return match ($this->operator) {
            'eq' => $actual === $expected[0],
            'ne' => $actual !== $expected[0],
            default => in_array($actual, $expected, true),
        };
    }

    /**
     * @return array{field: string, operator: string, value: string}
     */
    public function toArray(): array
    {
        return ['field' => $this->field, 'operator' => $this->operator, 'value' => $this->value];
    }
}
