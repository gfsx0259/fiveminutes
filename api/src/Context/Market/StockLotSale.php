<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;

#[Entity(repository: StockLotSaleRepository::class, table: 'stock_lot_sales')]
class StockLotSale
{
    #[Column(type: 'string')]
    private readonly string $country;

    #[Column(type: 'string')]
    private readonly string $vertical;

    #[Column(type: 'string', name: 'traffic_source')]
    private readonly string $trafficSource;

    #[Column(type: 'boolean', name: 'on_sale', typecast: 'bool')]
    private bool $onSale;

    #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
    private DateTimeInterface $updatedAt;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'buyer_id')]
        private readonly string $buyerId,
        string $country,
        string $vertical,
        string $trafficSource,
        bool $onSale,
        DateTimeInterface $updatedAt,
    ) {
        $country = strtoupper(trim($country));
        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            throw new InvalidArgumentException('Country must be an ISO code, like DE');
        }
        $vertical = strtolower(trim($vertical));
        if ($vertical === '' || strlen($vertical) > 64) {
            throw new InvalidArgumentException('Vertical is required');
        }
        $trafficSource = strtolower(trim($trafficSource));
        if ($trafficSource === '' || strlen($trafficSource) > 32) {
            throw new InvalidArgumentException('Traffic source is required');
        }
        $this->country = $country;
        $this->vertical = $vertical;
        $this->trafficSource = $trafficSource;
        $this->onSale = $onSale;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getBuyerId(): string
    {
        return $this->buyerId;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getVertical(): string
    {
        return $this->vertical;
    }

    public function getTrafficSource(): string
    {
        return $this->trafficSource;
    }

    public function isOnSale(): bool
    {
        return $this->onSale;
    }

    public function setOnSale(bool $onSale, Clock $clock): void
    {
        $this->onSale = $onSale;
        $this->updatedAt = $clock->now();
    }

    public function lotKey(): string
    {
        return StockLotKey::of($this->buyerId, $this->country, $this->vertical, $this->trafficSource);
    }
}
