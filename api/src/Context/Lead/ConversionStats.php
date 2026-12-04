<?php

declare(strict_types=1);

namespace App\Context\Lead;

/** Counts for CR: approved ÷ (approved + rejected + waiting). */
final readonly class ConversionStats
{
    public function __construct(
        public int $sold,
        public int $approved,
        public int $rejected,
        public int $waiting,
    ) {}

    public function decided(): int
    {
        return $this->approved + $this->rejected + $this->waiting;
    }

    /** Share of decided leads that converted, 0–1. Null when nothing decided yet. */
    public function cr(): ?float
    {
        $decided = $this->decided();
        if ($decided === 0) {
            return null;
        }

        return $this->approved / $decided;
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
