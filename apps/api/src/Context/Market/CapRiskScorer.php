<?php

declare(strict_types=1);

namespace App\Context\Market;

use DateTimeInterface;

/**
 * Risk hint for pending day/stock offers. Overlaps and wallet checks stay out until those exist in prod.
 */
final readonly class CapRiskScorer
{
    /**
     * @param list<array{volume: int, supplied: int}> $pastCaps
     * @return array{score: int, level: 'low'|'medium'|'high', factors: list<array{label: string, detail: string, points: int}>}
     */
    public function score(
        DateTimeInterface $now,
        DateTimeInterface $buyerCreatedAt,
        int $volume,
        int $presetCrPercent,
        ?int $buyerCrPercent,
        array $pastCaps,
    ): array {
        $factors = [];
        $ageDays = (int) floor(($now->getTimestamp() - $buyerCreatedAt->getTimestamp()) / 86_400);
        if ($ageDays < 3) {
            $factors[] = [
                'label' => 'Brand new account',
                'detail' => $ageDays <= 0 ? 'Created today' : 'Created ' . $ageDays . ' d ago',
                'points' => 30,
            ];
        } elseif ($ageDays < 30) {
            $factors[] = [
                'label' => 'Young account',
                'detail' => 'With us for ' . $ageDays . ' days',
                'points' => 15,
            ];
        } else {
            $factors[] = [
                'label' => 'Long history',
                'detail' => 'With us for ' . $ageDays . ' days',
                'points' => -10,
            ];
        }

        $total = count($pastCaps);
        if ($total === 0) {
            $factors[] = [
                'label' => 'No caps delivered yet',
                'detail' => 'No finished caps yet to judge by',
                'points' => 15,
            ];
        } else {
            $done = 0;
            foreach ($pastCaps as $cap) {
                if ($cap['volume'] > 0 && $cap['supplied'] >= (int) ceil($cap['volume'] * 0.9)) {
                    $done++;
                }
            }
            $missed = $total - $done;
            $share = $missed / $total;
            $factors[] = [
                'label' => $share > 0.3 ? 'Often misses caps' : 'Delivers caps',
                'detail' => $missed . ' of ' . $total . ' caps were not filled',
                'points' => (int) round($share * 40) - ($share < 0.15 ? 10 : 0),
            ];
        }

        if ($buyerCrPercent !== null) {
            $gap = ($presetCrPercent - $buyerCrPercent) / 100;
            if ($gap > 0.02) {
                $factors[] = [
                    'label' => 'Real CR below declared',
                    'detail' => sprintf(
                        'Declared %.1f%%, real %.1f%%',
                        $presetCrPercent,
                        $buyerCrPercent,
                    ),
                    'points' => min(25, (int) round($gap * 400)),
                ];
            }
        }

        if ($volume >= 150 && $ageDays < 30) {
            $factors[] = [
                'label' => 'Large cap for a young account',
                'detail' => $volume . ' leads a day',
                'points' => 10,
            ];
        }

        usort(
            $factors,
            static fn (array $left, array $right): int => $right['points'] <=> $left['points'],
        );

        $score = max(0, min(100, array_sum(array_column($factors, 'points')) + 20));
        $level = $score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low');

        return [
            'score' => $score,
            'level' => $level,
            'factors' => $factors,
        ];
    }
}
