<?php

declare(strict_types=1);

namespace App\Context\Lead;

use InvalidArgumentException;

/**
 * One universal lead-list filter: field + operator + value (comma/space list for in/not_in).
 */
final readonly class LeadSearchClause
{
    public const array FIELDS = [
        'phone',
        'email',
        'first_name',
        'last_name',
        'name',
        'ip',
        'traffic_source',
        'partner',
        'affiliate',
        'client_status',
    ];

    public const array OPERATORS = ['in', 'not_in', 'contains', 'prefix'];

    public function __construct(
        public string $field,
        public string $operator,
        public string $value,
    ) {
        if (!in_array($this->field, self::FIELDS, true)) {
            throw new InvalidArgumentException('Unknown search field');
        }
        if (!in_array($this->operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException('Unknown search operator');
        }
        if (trim($this->value) === '') {
            throw new InvalidArgumentException('Search value is empty');
        }
    }

    /**
     * @param mixed $raw
     * @return list<self>
     */
    public static function listFrom(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $field = isset($row['field']) && is_string($row['field']) ? $row['field'] : '';
            $operator = isset($row['op']) && is_string($row['op'])
                ? $row['op']
                : (isset($row['operator']) && is_string($row['operator']) ? $row['operator'] : '');
            $value = isset($row['value']) && is_string($row['value']) ? $row['value'] : '';
            try {
                $out[] = new self($field, $operator, $value);
            } catch (InvalidArgumentException) {
                continue;
            }
            if (count($out) >= 20) {
                break;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    public function values(): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (string $item): string => str_replace(':', '', $item), preg_split('/[\s,;]+/', $this->value) ?: []),
            static fn (string $item): bool => $item !== '',
        )));
    }
}
