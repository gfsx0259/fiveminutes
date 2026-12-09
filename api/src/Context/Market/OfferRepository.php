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

    public function findById(string $id): ?Offer
    {
        $found = $this->findByPK($id);

        return $found instanceof Offer ? $found : null;
    }

    /**
     * Day offers still open after their service date (pending applications + approved caps).
     *
     * @return Collection<int, Offer>
     */
    public function findExpiredOpenDayOffers(DateTimeInterface $beforeDay): Collection
    {
        /** @var list<Offer> $entities */
        $entities = array_values(
            $this->select()
                ->where([
                    'stock' => false,
                ])
                ->where('status', 'in', [
                    OfferStatus::Pending->value,
                    OfferStatus::Approved->value,
                ])
                ->where('serviceOn', '<', $beforeDay)
                ->orderBy('serviceOn', 'ASC')
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }
}
