<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;

final readonly class OfferCanceller
{
    public function __construct(
        private Clock $clock,
        private OfferRepository $offers,
        private EntityManagerInterface $entityManager,
    ) {}

    public function cancel(User $buyer, string $id): Offer
    {
        $offer = $this->offers->findById($id);
        if (
            !$offer instanceof Offer
            || $offer->getOrganizationId() !== $buyer->getOrganizationId()
            || ($buyer->getRole() === UserRole::Buyer && $offer->getBuyerId() !== $buyer->getId())
        ) {
            throw new OfferMissingException('Offer was not found');
        }
        if ($buyer->getRole() !== UserRole::Buyer) {
            throw new DomainException('Only the affiliate who sent the offer can cancel it');
        }
        $offer->cancel($this->clock->now());
        $this->entityManager->persist($offer);
        $this->entityManager->run();

        return $offer;
    }
}
