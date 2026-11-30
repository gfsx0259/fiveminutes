<?php

declare(strict_types=1);

namespace App\Context\Postback;

use InvalidArgumentException;

/**
 * A postback goes to an address the user typed, so it must not reach our own network.
 */
final readonly class PostbackUrlGuard
{
    public function __construct(private bool $allowPrivate = false) {}

    public function check(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('URL must be an http or https address');
        }
        if ($this->allowPrivate) {
            return;
        }
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);
        if ($addresses === []) {
            throw new InvalidArgumentException('Host cannot be resolved: ' . $host);
        }
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException('Address is not public: ' . $host);
            }
        }
    }
}
