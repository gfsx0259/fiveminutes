<?php

declare(strict_types=1);

namespace App\Context\Lead;

/**
 * Counts for buyer CR by segment (CPL and CPA alike).
 * sold — placement status sold (handed to a partner).
 * approved — client_deposit; rejected — client_rejected; waiting — sold with neither.
 * CR = approved ÷ sold.
 */
final readonly class ConversionStats
{
    public function __construct(
        public int $sold,
        public int $approved,
        public int $rejected,
        public int $waiting,
    ) {}

    /** @deprecated Kept for API payload; not used in CR. */
    public function decided(): int
    {
        return $this->approved + $this->rejected + $this->waiting;
    }

    /** Share of sold leads that deposited, 0–1. Null when nothing sold yet. */
    public function cr(): ?float
    {
        if ($this->sold === 0) {
            return null;
        }

        return $this->approved / $this->sold;
    }

    /** Integer percent for UI next to preset CR. */
    public function crPercent(): ?int
    {
        $cr = $this->cr();

        return $cr === null ? null : (int) round($cr * 100);
    }

    /**
     * @return array{sold: int, approved: int, rejected: int, waiting: int, decided: int, cr: float|null, crPercent: int|null}
     */
    public function toArray(): array
    {
        return [
            'sold' => $this->sold,
            'approved' => $this->approved,
            'rejected' => $this->rejected,
            'waiting' => $this->waiting,
            'decided' => $this->decided(),
            'cr' => $this->cr(),
            'crPercent' => $this->crPercent(),
        ];
    }

    public static function empty(): self
    {
        return new self(0, 0, 0, 0);
    }
}
