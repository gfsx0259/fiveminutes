<?php

declare(strict_types=1);

namespace App\Context\Postback;

use InvalidArgumentException;

/**
 * A postback goes to an address the user typed, so it must not reach our own network.
 */
final readonly class PostbackUrlGuard
{
    private const array BLOCKED_V4 = [
        ['100.64.0.0', 10],
        ['192.0.0.0', 24],
        ['198.18.0.0', 15],
    ];

    private const string MAPPED_V4 = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

    private const string NAT64 = "\0\x64\xff\x9b\0\0\0\0\0\0\0\0";

    public function __construct(private bool $allowPrivate = false) {}

    /**
     * @return array<string, mixed>
     */
    public function pinned(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('URL must be an http or https address');
        }
        if ($this->allowPrivate) {
            return [];
        }
        $addresses = $this->addresses($host);
        if ($addresses === []) {
            throw new InvalidArgumentException('Host cannot be resolved: ' . $host);
        }
        foreach ($addresses as $address) {
            if (!$this->isPublic($address)) {
                throw new InvalidArgumentException('Address is not public: ' . $host);
            }
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $address = str_contains($addresses[0], ':') ? '[' . $addresses[0] . ']' : $addresses[0];

        return ['curl' => [CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $host, $port, $address)]]];
    }

    /**
     * @return list<string>
     */
    private function addresses(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }
        $addresses = gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        return array_values(array_unique($addresses));
    }

    private function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        $packed = inet_pton($address);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 16) {
            $prefix = substr($packed, 0, 12);
            if ($prefix === self::MAPPED_V4 || $prefix === self::NAT64) {
                $embedded = inet_ntop(substr($packed, 12));

                return $embedded !== false && $this->isPublic($embedded);
            }

            return true;
        }
        foreach (self::BLOCKED_V4 as [$network, $bits]) {
            $mask = -1 << (32 - $bits);
            if ((ip2long($address) & $mask) === (ip2long($network) & $mask)) {
                return false;
            }
        }

        return true;
    }
}
