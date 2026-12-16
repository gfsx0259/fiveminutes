<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use DateTimeInterface;

final readonly class WalletBook
{
    public function __construct(private PayoutWalletRepository $wallets) {}

    /**
     * @return array<string, list<array<string, mixed>>> wallets in the DemoWallet shape by account id
     */
    public function byAccount(string $organizationId): array
    {
        $book = [];
        foreach ($this->wallets->findByOrganization($organizationId) as $wallet) {
            $decidedAt = $wallet->getDecidedAt();
            $book[$wallet->getAccountId()][] = [
                'id' => $wallet->getId(),
                'address' => $wallet->getAddress(),
                'network' => $this->network($wallet->getMethod()),
                'direction' => $wallet->getDirection()->value,
                'state' => $wallet->getState()->value,
                'addedAt' => $this->millis($wallet->getCreatedAt()),
                'verifiedBy' => $wallet->getDecidedBy(),
                'suspicious' => $wallet->isSuspicious(),
                'note' => $wallet->getNote(),
                'decidedAt' => $decidedAt === null ? null : $this->millis($decidedAt),
            ];
        }

        return $book;
    }

    public function network(FundsMethod $method): string
    {
        return match ($method) {
            FundsMethod::UsdtTrc20 => 'USDT TRC20',
            FundsMethod::UsdtErc20 => 'USDT ERC20',
            FundsMethod::Wire => 'Bank wire',
        };
    }

    private function millis(DateTimeInterface $at): int
    {
        return $at->getTimestamp() * 1000;
    }
}
