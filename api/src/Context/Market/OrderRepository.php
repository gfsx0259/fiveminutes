<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Order>
 */
class OrderRepository extends Repository
{
    /**
     * @return Collection<int, Order>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    /**
     * @return Collection<int, Order>
     */
    public function findByPartner(string $organizationId, string $partnerId): Collection
    {
        return $this->ordered([
            'organizationId' => $organizationId,
            'partnerId' => $partnerId,
        ]);
    }

    public function findById(string $id): ?Order
    {
        $found = $this->findByPK($id);

        return $found instanceof Order ? $found : null;
    }

    /**
     * Day orders still open (running or paused). Caller filters by local timezone day.
     *
     * @return Collection<int, Order>
     */
    public function findOpenDayOrders(): Collection
    {
        /** @var list<Order> $entities */
        $entities = array_values(
            $this->select()
                ->where(['stock' => false])
                ->where('status', 'in', [
                    OrderStatus::InProgress->value,
                    OrderStatus::Paused->value,
                ])
                ->orderBy('serviceOn', 'ASC')
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }
}
