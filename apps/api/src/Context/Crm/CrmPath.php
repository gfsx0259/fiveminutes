<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * Reads a dotted path out of a decoded answer (`data.valid.0.id`) and checks a condition against the found value.
 * A condition is `{"path": …, "eq": …}`, `{"path": …, "not_empty": true}` or `{"path": …, "in": […]}`.
 */
final class CrmPath
{
    public static function read(mixed $tree, string $path): mixed
    {
        if ($path === '') {
            return $tree;
        }
        foreach (explode('.', $path) as $step) {
            if (!is_array($tree) || !array_key_exists($step, $tree)) {
                return null;
            }
            $tree = $tree[$step];
        }

        return $tree;
    }

    public static function text(mixed $tree, string $path): ?string
    {
        $value = self::read($tree, $path);
        if ($value === null || is_array($value)) {
            return null;
        }
        $text = self::normalize($value);

        return $text === '' ? null : $text;
    }

    /**
     * @param array<string, mixed> $condition
     */
    public static function holds(mixed $tree, array $condition): bool
    {
        $path = $condition['path'] ?? null;
        if (!is_string($path) || $path === '') {
            return false;
        }
        $actual = self::read($tree, $path);
        if (array_key_exists('not_empty', $condition)) {
            return $actual !== null && $actual !== '' && $actual !== [] && $actual !== false;
        }
        if (array_key_exists('eq', $condition)) {
            return self::normalize($actual) === self::normalize($condition['eq']);
        }
        if (array_key_exists('in', $condition) && is_array($condition['in'])) {
            return in_array(self::normalize($actual), array_map(self::normalize(...), $condition['in']), true);
        }

        return false;
    }

    /**
     * @param array<string, mixed> $condition
     */
    public static function valid(array $condition): bool
    {
        if (!is_string($condition['path'] ?? null) || $condition['path'] === '') {
            return false;
        }
        $kinds = array_intersect(['eq', 'not_empty', 'in'], array_keys($condition));

        return count($kinds) === 1
            && (!array_key_exists('in', $condition) || (is_array($condition['in']) && array_is_list($condition['in']) && $condition['in'] !== []));
    }

    private static function normalize(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value),
        };
    }
}
