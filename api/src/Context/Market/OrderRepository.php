<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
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

    /**
     * @param list<string> $ids
     * @return Collection<int, Order>
     */
    public function findByIds(string $organizationId, array $ids): Collection
    {
        if ($ids === []) {
            return new ArrayCollection([]);
        }

        /** @var list<Order> $entities */
        $entities = array_values(
            $this->select()
                ->where(['organizationId' => $organizationId])
                ->where('id', 'in', $ids)
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }

    /**
     * In-progress day orders whose service day is exactly $day.
     *
     * @return Collection<int, Order>
     */
    public function findLiveOn(string $organizationId, ?string $partnerId, string $day): Collection
    {
        $scope = [
            'organizationId' => $organizationId,
            'stock' => false,
            'status' => OrderStatus::InProgress->value,
            'serviceOn' => $day,
        ];
        if ($partnerId !== null) {
            $scope['partnerId'] = $partnerId;
        }

        return new ArrayCollection(array_values($this->select()->where($scope)->fetchAll()));
    }

    /**
     * Day orders whose service day falls in the inclusive range. Stock orders stay out.
     *
     * @return Collection<int, Order>
     */
    public function findServiceDays(string $organizationId, string $from, string $to): Collection
    {
        /** @var list<Order> $entities */
        $entities = array_values(
            $this->select()
                ->where(['organizationId' => $organizationId, 'stock' => false])
                ->where('serviceOn', 'between', $from, $to)
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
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
    public function findInProgressIn(string $organizationId): Collection
    {
        return $this->ordered([
            'organizationId' => $organizationId,
            'status' => OrderStatus::InProgress->value,
        ]);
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
