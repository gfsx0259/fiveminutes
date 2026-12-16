<?php

declare(strict_types=1);

namespace App\Context\Lead;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use DomainException;
use InvalidArgumentException;

#[Entity(repository: PlacementRepository::class, table: 'lead_placements')]
class Placement
{
    #[Column(type: 'datetime', name: 'charged_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $chargedAt = null;

    #[Column(type: 'integer', name: 'partner_pays_cents', nullable: true, typecast: 'int')]
    private ?int $partnerPaysCents = null;

    #[Column(type: 'integer', name: 'platform_fee_cents', nullable: true, typecast: 'int')]
    private ?int $platformFeeCents = null;

    #[Column(type: 'datetime', name: 'announced_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $announcedAt = null;

    public function __construct(
        #[Column(type: 'uuid', primary: true, name: 'lead_uuid')]
        private readonly string $leadUuid,
        #[Column(type: 'uuid', name: 'order_id', nullable: true)]
        private ?string $orderId,
        #[Column(type: 'uuid', name: 'seller_id', nullable: true)]
        private ?string $sellerId,
        #[Column(type: 'integer', name: 'price_cents', typecast: 'int')]
        private int $priceCents,
        #[Column(type: 'datetime', name: 'sold_at', nullable: true, typecast: 'datetime')]
        private ?DateTimeInterface $soldAt,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {
        if ($this->priceCents < 0) {
            throw new InvalidArgumentException('Price must be zero or positive');
        }
        $sold = $this->orderId !== null;
        if ($sold !== ($this->sellerId !== null) || $sold !== ($this->soldAt !== null) || $sold !== ($this->priceCents > 0)) {
            throw new InvalidArgumentException('Placement must be sold or stocked as a whole');
        }
    }

    public function getLeadUuid(): string
    {
        return $this->leadUuid;
    }

    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function getSellerId(): ?string
    {
        return $this->sellerId;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getSoldAt(): ?DateTimeInterface
    {
        return $this->soldAt;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function isSold(): bool
    {
        return $this->orderId !== null;
    }

    public function isCharged(): bool
    {
        return $this->chargedAt !== null;
    }

    public function getPartnerPaysCents(): ?int
    {
        return $this->partnerPaysCents;
    }

    public function getPlatformFeeCents(): ?int
    {
        return $this->platformFeeCents;
    }

    public function hasSplit(): bool
    {
        return $this->partnerPaysCents !== null && $this->platformFeeCents !== null;
    }

    public function rememberSplit(int $partnerPaysCents, int $platformFeeCents): void
    {
        if ($this->hasSplit()) {
            return;
        }
        if ($partnerPaysCents < 0 || $platformFeeCents < 0 || $platformFeeCents > $partnerPaysCents) {
            throw new InvalidArgumentException('Split is not valid');
        }
        $this->partnerPaysCents = $partnerPaysCents;
        $this->platformFeeCents = $platformFeeCents;
    }

    public function isAnnounced(): bool
    {
        return $this->announcedAt !== null;
    }

    public function sell(string $orderId, string $sellerId, int $priceCents, DateTimeInterface $at): void
    {
        if ($this->isSold()) {
            throw new DomainException('Lead is already sold');
        }
        if ($priceCents <= 0) {
            throw new InvalidArgumentException('Price must be positive');
        }
        $this->orderId = $orderId;
        $this->sellerId = $sellerId;
        $this->priceCents = $priceCents;
        $this->soldAt = $at;
    }

    public function charge(DateTimeInterface $at): void
    {
        $this->chargedAt ??= $at;
    }

    public function announce(DateTimeInterface $at): void
    {
        $this->announcedAt ??= $at;
    }
}
