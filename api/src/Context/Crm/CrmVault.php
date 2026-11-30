<?php

declare(strict_types=1);

namespace App\Context\Crm;

use RuntimeException;

/**
 * Keeps secret values of a connection (API keys, passwords of a CRM) encrypted in the database.
 * The key comes from `RIDER_CRM_KEY`: 32 random bytes in base64 (`php -r 'echo base64_encode(random_bytes(32));'`).
 */
final readonly class CrmVault
{
    private const string PREFIX = 'enc:';

    public const string MASK = '••••';

    public function __construct(private string $key) {}

    public function seal(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return self::PREFIX . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $this->key()));
    }

    public function open(string $sealed): string
    {
        if (!str_starts_with($sealed, self::PREFIX)) {
            throw new RuntimeException('The value is not sealed');
        }
        $raw = base64_decode(substr($sealed, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('The sealed value is broken');
        }
        $plain = sodium_crypto_secretbox_open(
            substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key(),
        );
        if ($plain === false) {
            throw new RuntimeException('The sealed value cannot be opened with this key');
        }

        return $plain;
    }

    /**
     * What the dashboard shows instead of a secret: the mask and the last four characters of a long value.
     */
    public static function mask(string $plain): string
    {
        if ($plain === '') {
            return '';
        }

        return self::MASK . (mb_strlen($plain) > 8 ? mb_substr($plain, -4) : '');
    }

    private function key(): string
    {
        $key = base64_decode($this->key, true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('RIDER_CRM_KEY must be 32 random bytes in base64');
        }

        return $key;
    }
}
