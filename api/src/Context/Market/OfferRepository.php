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
    /**
     * Approved and pending day offers on the given service days. Coverage ignores the rest.
     *
     * @return Collection<int, Offer>
     */
    public function findCoveringDays(string $organizationId, string $from, string $to): Collection
    {
        /** @var list<Offer> $entities */
        $entities = array_values(
            $this->select()
                ->where(['organizationId' => $organizationId, 'stock' => false])
                ->where('status', 'in', [OfferStatus::Approved->value, OfferStatus::Pending->value])
                ->where('serviceOn', 'between', $from, $to)
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }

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

    /**
     * @return Collection<int, Offer>
     */
    public function findPendingByOrganization(string $organizationId): Collection
    {
        /** @var list<Offer> $entities */
        $entities = array_values(
            $this->select()
                ->where([
                    'organizationId' => $organizationId,
                    'status' => OfferStatus::Pending->value,
                ])
                ->orderBy('createdAt', 'ASC')
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }

    /**
     * Finished offers of the given buyers — history for Approvals Caps.
     *
     * @param list<string> $buyerIds
     * @return Collection<int, Offer>
     */
    public function findFinishedByBuyers(string $organizationId, array $buyerIds): Collection
    {
        $buyerIds = array_values(array_unique(array_filter($buyerIds)));
        if ($buyerIds === []) {
            return new ArrayCollection();
        }

        /** @var list<Offer> $entities */
        $entities = array_values(
            $this->select()
                ->where([
                    'organizationId' => $organizationId,
                    'status' => OfferStatus::Finished->value,
                ])
                ->where('buyerId', 'in', $buyerIds)
                ->orderBy('createdAt', 'DESC')
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }

    /**
     * @param list<string> $statuses
     */
    public function countCreatedSince(string $organizationId, DateTimeInterface $since, array $statuses): int
    {
        if ($statuses === []) {
            return 0;
        }

        return $this->select()
            ->where(['organizationId' => $organizationId])
            ->where('status', 'in', $statuses)
            ->where('createdAt', '>=', $since)
            ->count();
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
