<?php

declare(strict_types=1);

namespace App\Context\Market;

/** Catalog, what the partner pays after a personal discount, the platform fee, and the buyer remainder. */
final readonly class SaleSplit
{
    public function __construct(
        public int $catalogCents,
        public int $partnerPaysCents,
        public int $feeCents,
        public int $buyerNetCents,
    ) {}

    public static function of(int $catalogCents, float $discountPercent, float $feePercent): self
    {
        $catalogCents = max(0, $catalogCents);
        $partnerPays = $catalogCents - Markup::cut($catalogCents, $discountPercent);
        $fee = Markup::cut($partnerPays, $feePercent);

        return new self($catalogCents, $partnerPays, $fee, $partnerPays - $fee);
    }

    public static function stored(int $catalogCents, int $partnerPaysCents, int $feeCents): self
    {
        $partnerPaysCents = max(0, $partnerPaysCents);
        $feeCents = max(0, min($feeCents, $partnerPaysCents));

        return new self(max(0, $catalogCents), $partnerPaysCents, $feeCents, $partnerPaysCents - $feeCents);
    }
}
