<?php

declare(strict_types=1);

namespace App\Context\Market;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: StockBlockRepository::class, table: 'stock_blocks')]
class StockBlock
{
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'buyer_id')]
        private readonly string $buyerId,
        #[Column(type: 'string')]
        private readonly string $vertical,
        #[Column(type: 'string')]
        private readonly string $country,
        #[Column(type: 'string')]
        private readonly string $model,
        #[Column(type: 'string', name: 'created_by')]
        private readonly string $createdBy,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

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

    public function getVertical(): string
    {
        return $this->vertical;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getCreatedBy(): string
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }
}
