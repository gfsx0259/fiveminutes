<?php

declare(strict_types=1);

namespace App\Context\Wallet;

final readonly class WalletBook
{
    /**
     * @return array<string, list<array<string, mixed>>> wallets in the DemoWallet shape by account id
     */
    public function byAccount(string $organizationId): array
    {
        return [];
    }
}
