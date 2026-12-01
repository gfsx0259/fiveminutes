<?php

declare(strict_types=1);

namespace App;

final class RequestPath
{
    public const string QUERY_ANY = 'any';
    /**
     * Path only: leading slash, no query, no trailing slash (except `/`).
     */
    public static function normalize(string $path): string
    {
        $path = trim($path);
        $queryAt = strpos($path, '?');
        if ($queryAt !== false) {
            $path = substr($path, 0, $queryAt);
        }

        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    /**
     * Store ingest/status as `/path` or `/path?key=value`. Host is dropped if a full URL is pasted.
     */
    public static function template(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $path = $raw;
        $query = '';

        if (preg_match('#^https?://#i', $raw) === 1) {
            $parts = parse_url($raw);
            $path = is_array($parts) ? (string) ($parts['path'] ?? '/') : '/';
            $query = is_array($parts) ? (string) ($parts['query'] ?? '') : '';
        } else {
            $queryAt = strpos($raw, '?');
            if ($queryAt !== false) {
                $path = substr($raw, 0, $queryAt);
                $query = substr($raw, $queryAt + 1);
            }
        }

        $path = self::normalize($path);
        if ($path === '') {
            return null;
        }

        $query = trim($query);
        if ($query === '') {
            return $path;
        }

        return $path . '?' . $query;
    }

    /**
     * @return array<string, string>
     */
    public static function queryMap(?string $template): array
    {
        if ($template === null || $template === '') {
            return [];
        }

        $queryAt = strpos($template, '?');
        if ($queryAt === false) {
            return [];
        }

        $query = substr($template, $queryAt + 1);
        if ($query === '') {
            return [];
        }

        $params = [];
        parse_str($query, $params);

        $map = [];
        foreach ($params as $key => $value) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            if (is_array($value)) {
                $value = $value[0] ?? '';
            }
            $map[$key] = trim((string) $value);
        }

        return $map;
    }

    public static function isWildcardQueryValue(string $expected): bool
    {
        return $expected === '' || strcasecmp($expected, self::QUERY_ANY) === 0;
    }

    /**
     * Query plus scalar JSON/POST body keys. Query wins on collision.
     * Body is used so Trackbox `type=4` on the deposit overlay can share `/api/pull/customers`.
     *
     * @return array<string, string>
     */
    public static function paramBag(\Psr\Http\Message\ServerRequestInterface $request): array
    {
        $bag = [];
        $parsed = $request->getParsedBody();
        if (!is_array($parsed)) {
            $body = $request->getBody();
            $decoded = json_decode((string) $body, true);
            if ($body->isSeekable()) {
                $body->rewind();
            }
            $parsed = is_array($decoded) ? $decoded : [];
        }

        foreach ($parsed as $key => $value) {
            $scalar = self::scalarParam($key, $value);
            if ($scalar !== null) {
                $bag[$scalar[0]] = $scalar[1];
            }
        }

        foreach ($request->getQueryParams() as $key => $value) {
            $scalar = self::scalarParam($key, $value);
            if ($scalar !== null) {
                $bag[$scalar[0]] = $scalar[1];
            }
        }

        return $bag;
    }

    /**
     * How well `$params` satisfies the query (or body) keys on a stored path template.
     * `-1` = required key missing or exact value mismatch. `0` = pathname-only template.
     *
     * @param array<string, string> $params
     */
    public static function queryScore(?string $template, array $params): int
    {
        if ($template === null || $template === '') {
            return -1;
        }

        $required = self::queryMap($template);
        foreach ($required as $key => $expected) {
            $value = $params[$key] ?? '';
            if ($value === '') {
                return -1;
            }
            if (!self::isWildcardQueryValue($expected) && $value !== $expected) {
                return -1;
            }
        }

        return count($required);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private static function scalarParam(mixed $key, mixed $value): ?array
    {
        if (!is_string($key) || $key === '') {
            return null;
        }
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }
        if (!is_scalar($value)) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : [$key, $trimmed];
    }

    public static function ofRequest(\Psr\Http\Message\ServerRequestInterface $request): string
    {
        return self::normalize($request->getUri()->getPath());
    }

    public static function isReserved(string $path): bool
    {
        $path = self::normalize($path);

        return in_array($path, [
            '/swagger',
            '/swagger/json-url',
            '/v1/adapter-contract',
        ], true)
            || str_starts_with($path, '/v1/adapter-contract/')
            || str_starts_with($path, '/v1/leads');
    }
}
