<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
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

    public function lockById(string $id): ?Order
    {
        $found = $this->select()->wherePK($id)->forUpdate()->fetchOne();

        return $found instanceof Order ? $found : null;
    }

    /**
     * @return Collection<int, Order>
     */
    public function findInProgress(): Collection
    {
        return $this->ordered(['status' => OrderStatus::InProgress->value]);
    }

    /**
     * @return Collection<int, Order>
     */
    public function findInProgressOf(string $partnerId): Collection
    {
        return $this->ordered([
            'partnerId' => $partnerId,
            'status' => OrderStatus::InProgress->value,
        ]);
    }

    /**
     * @return Collection<int, Order>
     */
    public function findPausedOf(string $partnerId, string $reason): Collection
    {
        return $this->ordered([
            'partnerId' => $partnerId,
            'status' => OrderStatus::Paused->value,
            'pauseReason' => $reason,
        ]);
    }

    /**
     * @return Collection<int, Order>
     */
    public function findUnfinishedDayOrders(DateTimeInterface $until): Collection
    {
        return $this->ordered([
            'stock' => false,
            'status' => ['!=' => OrderStatus::Finished->value],
            'serviceOn' => ['<=' => $until->format('Y-m-d')],
        ]);
    }
}
