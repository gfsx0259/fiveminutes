<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Context\Market\Offer;
use App\Context\Market\OfferMissingException;
use App\Context\Market\OfferRepository;

final readonly class TeamDemands
{
    public function __construct(
        private TeamAssets $assets,
        private OfferRepository $offers,
    ) {}

    public function sees(Seat $seat, ?string $offerId): bool
    {
        return $this->assets->sees($seat, AssetKind::Demand, $offerId);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function present(Seat $seat, array $rows): array
    {
        return $this->assets->present($seat, AssetKind::Demand, $rows);
    }

    public function unitForNewDemand(Seat $seat, ?string $requested): ?string
    {
        return $this->assets->unitForNew($seat, $requested, AssetKind::Demand);
    }

    public function place(Seat $seat, Offer $offer, ?string $unitId): void
    {
        $this->assets->place($seat, AssetKind::Demand, $offer->getId(), $unitId, ['volume' => $offer->getVolume()]);
    }

    public function move(Seat $seat, string $offerId, ?string $unitId): void
    {
        $offer = $this->offers->findByPK($offerId);
        if (!$offer instanceof Offer || $offer->getBuyerId() !== $seat->getAccount()->getId()) {
            throw new OfferMissingException('Demand not found');
        }

        $this->assets->move($seat, AssetKind::Demand, $offerId, $offer->getCreatedAt(), $unitId);
    }
}
