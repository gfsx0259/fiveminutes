<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * Stops knocking on a host that keeps failing. A dead endpoint costs a worker the full timeout on every message
 * and holds the whole partition back, so after a few failures in a row the worker skips the host for a while
 * and lets the retry topics take the messages.
 */
final class HostBreaker
{
    /** @var array<string, int> */
    private array $failures = [];
    /** @var array<string, float> */
    private array $openUntil = [];

    public function __construct(
        private readonly int $threshold = 5,
        private readonly float $cooldown = 30.0,
    ) {}

    public function allows(string $url): bool
    {
        $host = $this->host($url);

        return ($this->openUntil[$host] ?? 0.0) <= microtime(true);
    }

    public function succeeded(string $url): void
    {
        $host = $this->host($url);
        unset($this->failures[$host], $this->openUntil[$host]);
    }

    public function failed(string $url): void
    {
        $host = $this->host($url);
        $this->failures[$host] = ($this->failures[$host] ?? 0) + 1;
        if ($this->failures[$host] >= $this->threshold) {
            // After the cooldown one message is let through; it closes the breaker or opens it again.
            $this->openUntil[$host] = microtime(true) + $this->cooldown;
            $this->failures[$host] = $this->threshold - 1;
        }
    }

    private function host(string $url): string
    {
        return strtolower((string) parse_url($url, PHP_URL_HOST));
    }
}
