<?php

declare(strict_types=1);

namespace App\Context\Postback;

use InvalidArgumentException;

final readonly class PostbackFilters
{
    /**
     * @param array<mixed, mixed> $rows
     * @return list<PostbackFilter>
     */
    public function parse(array $rows): array
    {
        $filters = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Filter must be an object');
            }
            $filters[] = new PostbackFilter(
                is_string($row['field'] ?? null) ? $row['field'] : '',
                is_string($row['operator'] ?? null) ? $row['operator'] : '',
                is_string($row['value'] ?? null) ? $row['value'] : '',
            );
        }
        if (count($filters) > 10) {
            throw new InvalidArgumentException('A postback holds at most 10 filters');
        }

        return $filters;
    }

    /**
     * @param list<PostbackFilter> $filters
     */
    public function pass(array $filters, PostbackPayload $payload): bool
    {
        foreach ($filters as $filter) {
            if (!$filter->matches($payload)) {
                return false;
            }
        }

        return true;
    }
}
