<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * Flat macro values of one event, like `lead.email` => `ada@example.com`.
 */
final readonly class PostbackPayload
{
    /**
     * @param array<string, string> $values
     */
    public function __construct(private array $values) {}

    public function get(string $macro): string
    {
        return $this->values[$macro] ?? '';
    }

    public function has(string $macro): bool
    {
        return array_key_exists($macro, $this->values);
    }

    /**
     * @return array<string, string>
     */
    public function values(): array
    {
        return $this->values;
    }
}
