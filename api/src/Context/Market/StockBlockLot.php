<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\Report\ShelfGroup;

final readonly class StockBlockLot
{
    /**
     * @param list<int> $addedAt
     * @param list<ShelfGroup> $segments
     */
    public function __construct(
        public string $id,
        public string $buyerId,
        public string $vertical,
        public string $country,
        public string $model,
        public int $count,
        public array $addedAt,
        public int $basePriceCents,
        public bool $onSale,
        public int $soldFromStock,
        public array $segments,
    ) {}

    public function label(): string
    {
        return ucfirst($this->vertical) . ' ' . $this->country . ' ' . strtoupper($this->model);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'vertical' => ucfirst($this->vertical),
            'country' => $this->country,
            'model' => strtoupper($this->model),
            'buyerId' => $this->buyerId,
            'addedAt' => $this->addedAt,
            'count' => $this->count,
            'basePriceCents' => $this->basePriceCents,
            'priceCents' => $this->basePriceCents,
            'onSale' => $this->onSale,
            'soldFromStock' => $this->soldFromStock,
        ];
    }
}
