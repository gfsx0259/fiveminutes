<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Trackbox-style status poll: POST body `from` windows the list; leftover leads
 * yield numeric `nextToken` (unix UTC + 7-digit suffix, like Avelux).
 *
 * Elnopy-style GET `?page=N` (1-based) uses {@see page()} — a short last page
 * (or empty) is what StatusPuller uses to stop.
 */
final class StatusPollCursor
{
    public const int PAGE_SIZE = 2;

    /**
     * @param list<array<string, mixed>> $leads
     * @return array{leads: list<array<string, mixed>>, count: int, nextToken: ?string}
     */
    public static function page(array $leads, int $page, int $size = self::PAGE_SIZE): array
    {
        $page = max(1, $page);
        $size = max(1, $size);
        $slice = array_values(array_slice($leads, ($page - 1) * $size, $size));

        return [
            'leads' => $slice,
            'count' => count($slice),
            'nextToken' => null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $leads
     * @return array{leads: list<array<string, mixed>>, count: int, nextToken: ?string}
     */
    public static function slice(array $leads, mixed $from): array
    {
        $sorted = $leads;
        usort(
            $sorted,
            static fn (array $a, array $b): int => [self::leadTime($a), $a['id'] ?? 0]
                <=> [self::leadTime($b), $b['id'] ?? 0],
        );

        $fromTs = self::parseFrom($from);
        if ($fromTs !== null) {
            $sorted = array_values(array_filter(
                $sorted,
                static fn (array $lead): bool => self::leadTime($lead) >= $fromTs,
            ));
        }

        $page = array_slice($sorted, 0, self::PAGE_SIZE);
        $next = $sorted[self::PAGE_SIZE] ?? null;

        return [
            'leads' => $page,
            'count' => count($page),
            'nextToken' => $next === null ? null : self::token($next),
        ];
    }

    /**
     * Trackbox nextToken: first 10 digits = unix UTC; rest is opaque (lead id here).
     *
     * @param array<string, mixed> $lead
     */
    public static function token(array $lead): string
    {
        $time = self::leadTime($lead);
        $suffix = abs((int) ($lead['id'] ?? 0)) % 10_000_000;

        return sprintf('%d%07d', $time, $suffix);
    }

    private static function parseFrom(mixed $from): ?int
    {
        if ($from === null || $from === '') {
            return null;
        }

        $value = trim((string) $from);
        if (preg_match('/^\d{10,}$/', $value) === 1) {
            return (int) substr($value, 0, 10);
        }

        $parsed = strtotime($value . ' UTC');

        return $parsed === false ? null : $parsed;
    }

    /**
     * @param array<string, mixed> $lead
     */
    private static function leadTime(array $lead): int
    {
        foreach (['created', 'updated', 'created_at'] as $field) {
            if (!isset($lead[$field]) || $lead[$field] === '') {
                continue;
            }
            $value = $lead[$field];
            if ($value instanceof \DateTimeInterface) {
                return $value->getTimestamp();
            }
            $parsed = strtotime((string) $value);
            if ($parsed !== false) {
                return $parsed;
            }
        }

        return 0;
    }
}
