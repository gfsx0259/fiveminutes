<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Offer>
 */
class OfferRepository extends Repository
{
    /**
     * @return Collection<int, Offer>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    /**
     * @return Collection<int, Offer>
     */
    public function findByBuyer(string $organizationId, string $buyerId): Collection
    {
        return $this->ordered([
            'organizationId' => $organizationId,
            'buyerId' => $buyerId,
        ]);
    }

    /**
     * Offers asked since the given time, and every offer still waiting for a decision.
     *
     * @return Collection<int, Offer>
     */
    public function findForDesk(string $organizationId, DateTimeInterface $since): Collection
    {
        /** @var list<Offer> $offers */
        $offers = array_values(
            $this->select()
                ->where(['organizationId' => $organizationId])
                ->where(static fn ($query) => $query->where('createdAt', '>=', $since)->orWhere('status', OfferStatus::Pending->value))
                ->orderBy('createdAt', 'DESC')
                ->fetchAll(),
        );

        return new ArrayCollection($offers);
    }

    public function findById(string $id): ?Offer
    {
        $found = $this->findByPK($id);

        return $found instanceof Offer ? $found : null;
    }
}
