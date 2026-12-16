<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Context\Lead\PlacementRepository;
use App\Context\User\User;
use App\Value\Money;

final readonly class PartnerFunds
{
    public function __construct(private PlacementRepository $placements) {}

    public function reservedCents(User $account): int
    {
        return $this->placements->unchargedCents($account->getId());
    }

    public function availableCents(User $account): int
    {
        return max(0, $account->getBalance()->cents() - $this->reservedCents($account));
    }

    public function covers(User $account, Money $total): bool
    {
        return $this->availableCents($account) >= $total->cents();
    }
}
