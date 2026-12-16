<?php

declare(strict_types=1);

namespace App\Context\Market;

use InvalidArgumentException;

final readonly class Markup
{
    public function __construct(private float $percent = 10)
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Percent must be between 0 and 100');
        }
    }

    public function getPercent(): float
    {
        return $this->percent;
    }

    /** Catalog price — what the partner pays when there is no personal discount. */
    public function partnerPriceCents(int $catalogCents): int
    {
        return max(0, $catalogCents);
    }

    /** Rounded share of an amount. 5% of 9500 cents is 475. */
    public static function cut(int $cents, float $percent): int
    {
        if ($cents <= 0 || $percent <= 0) {
            return 0;
        }

        return intdiv($cents * (int) round($percent * 100) + 5000, 10000);
    }

    /** Platform fee withheld from the buyer on a sold lead. */
    public function platformFeeCents(int $catalogCents): int
    {
        return self::cut($catalogCents, $this->percent);
    }

    /** What the buyer receives after the platform fee. */
    public function buyerNetCents(int $catalogCents): int
    {
        if ($catalogCents <= 0) {
            return 0;
        }

        return $catalogCents - $this->platformFeeCents($catalogCents);
    }
}
