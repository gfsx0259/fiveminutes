<?php

declare(strict_types=1);

namespace App\Context\Team;

enum AssetKind: string
{
    case Order = 'order';
    case Demand = 'demand';

    public function noun(): string
    {
        return $this->value . 's';
    }

    public function opened(): TeamAction
    {
        return match ($this) {
            self::Order => TeamAction::OrderOpened,
            self::Demand => TeamAction::DemandOpened,
        };
    }

    public function moved(): TeamAction
    {
        return match ($this) {
            self::Order => TeamAction::OrderMoved,
            self::Demand => TeamAction::DemandMoved,
        };
    }
}
