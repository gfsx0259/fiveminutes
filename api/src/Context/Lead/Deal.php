<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Market\Order;
use App\Context\User\User;

final readonly class Deal
{
    public function __construct(
        public DealOutcome $outcome,
        public Lead $lead,
        public string $orderId,
        public ?Order $order = null,
        public ?User $partner = null,
    ) {}

    public function isSold(): bool
    {
        return $this->outcome === DealOutcome::Sold;
    }
}
