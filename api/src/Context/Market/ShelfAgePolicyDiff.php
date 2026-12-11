<?php

declare(strict_types=1);

namespace App\Context\Market;

final readonly class ShelfAgePolicyDiff
{
    /**
     * @return list<array{field: string, from: string, to: string}>
     */
    public function between(ShelfAgePolicy $before, ShelfAgePolicy $after): array
    {
        $changes = [];
        if ($before->horizonMinutes !== $after->horizonMinutes) {
            $changes[] = ['field' => 'Shelf horizon', 'from' => $this->hours($before->horizonMinutes), 'to' => $this->hours($after->horizonMinutes)];
        }
        foreach ($after->zones as $zone) {
            $old = $before->zoneById($zone->id);
            if ($old === null) {
                continue;
            }
            if ($old->discountPercent !== $zone->discountPercent) {
                $changes[] = ['field' => $zone->label . ' discount', 'from' => $old->discountPercent . '%', 'to' => $zone->discountPercent . '%'];
            }
            if ($old->startMinutes !== $zone->startMinutes) {
                $changes[] = ['field' => $zone->label . ' from', 'from' => $this->hours($old->startMinutes), 'to' => $this->hours($zone->startMinutes)];
            }
            if ($old->sellableOnShelf !== $zone->sellableOnShelf) {
                $changes[] = ['field' => $zone->label . ' on the shelf', 'from' => $old->sellableOnShelf ? 'Yes' : 'No', 'to' => $zone->sellableOnShelf ? 'Yes' : 'No'];
            }
        }

        return $changes;
    }

    private function hours(int $minutes): string
    {
        return $minutes % 60 === 0 ? ($minutes / 60) . ' h' : $minutes . ' min';
    }
}
