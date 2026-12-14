<?php

declare(strict_types=1);

namespace App\Context\Report;

use Doctrine\Common\Collections\Collection;

final readonly class DayBook
{
    public function __construct(
        private LeadTallies $tallies,
        private MoneyDays $money,
        private OrderModels $models,
    ) {}

    /**
     * @return list<array<string, int|string>>
     */
    public function days(string $organizationId, ReportWindow $window): array
    {
        $bought = $this->tallies->bought($organizationId, $window);
        $sent = $this->tallies->sent($organizationId, $window);
        $models = $this->models->of(array_merge(
            $bought->map(static fn (LeadTally $tally): string => $tally->orderId)->toArray(),
            $sent->map(static fn (LeadTally $tally): string => $tally->orderId)->toArray(),
        ));

        $rows = [];
        $this->count($rows, $bought, $models, true);
        $this->count($rows, $sent, $models, false);
        foreach ($this->money->of($organizationId, $window) as $day) {
            $row = &$this->row($rows, $day->accountId, $day->day);
            $row['moneyCents'] += $day->chargedCents + $day->creditedCents;
            $row['feeCents'] += $day->feeCents;
            unset($row);
        }

        $list = array_values($rows);
        usort($list, static fn (array $left, array $right): int => [$left['day'], $left['accountId']] <=> [$right['day'], $right['accountId']]);

        return $list;
    }

    /**
     * @param array<string, array<string, int|string>> $rows
     * @param Collection<int, LeadTally> $tallies
     * @param Collection<string, string> $models
     */
    private function count(array &$rows, Collection $tallies, Collection $models, bool $partner): void
    {
        foreach ($tallies as $tally) {
            $row = &$this->row($rows, $tally->key, $tally->day);
            $row['leads'] += $tally->count;
            if ($partner || $tally->isSold()) {
                $row['sold'] += $tally->count;
                $model = $models->get($tally->orderId);
                if ($model === 'cpl') {
                    $row['cpl'] += $tally->count;
                } elseif ($model === 'cpa') {
                    $row['cpa'] += $tally->count;
                }
            }
            match ($tally->outcome($models->get($tally->orderId))) {
                'approved' => $row['approved'] += $tally->count,
                'rejected' => $row['rejected'] += $tally->count,
                'waiting' => $row['waiting'] += $tally->count,
                default => null,
            };
            unset($row);
        }
    }

    /**
     * @param array<string, array<string, int|string>> $rows
     * @return array<string, int|string>
     */
    private function &row(array &$rows, string $accountId, int $day): array
    {
        $key = $accountId . '|' . $day;
        if (!isset($rows[$key])) {
            $rows[$key] = [
                'accountId' => $accountId,
                'day' => $day,
                'leads' => 0,
                'sold' => 0,
                'cpl' => 0,
                'cpa' => 0,
                'approved' => 0,
                'rejected' => 0,
                'waiting' => 0,
                'moneyCents' => 0,
                'feeCents' => 0,
            ];
        }

        return $rows[$key];
    }
}
