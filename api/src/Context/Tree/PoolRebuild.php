<?php

declare(strict_types=1);

namespace App\Context\Tree;

use App\Clock;
use App\Context\Market\OrderRepository;
use App\Context\Organization\OrganizationRepository;
use Cycle\ORM\EntityManagerInterface;
use DateTimeZone;

final readonly class PoolRebuild
{
    public function __construct(
        private OrganizationRepository $organizations,
        private OrderRepository $orders,
        private OrderPool $pool,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array{published: int, removed: int}
     */
    public function run(): array
    {
        $this->entityManager->clean(true);
        $now = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        $published = 0;
        $open = [];
        foreach ($this->orders->findInProgress() as $order) {
            $this->pool->publish($order, $now);
            $open[$order->getId()] = true;
            ++$published;
        }

        $removed = 0;
        foreach ($this->organizations->findAll() as $organization) {
            foreach ($this->pool->members($organization->getId()) as $member) {
                if (isset($open[$member->orderId])) {
                    continue;
                }
                $order = $this->orders->findById($member->orderId);
                if ($order === null) {
                    $this->pool->remove($organization->getId(), $member->presetId, $member->orderId);
                } else {
                    $this->pool->publish($order, $now);
                }
                ++$removed;
            }
        }

        return ['published' => $published, 'removed' => $removed];
    }
}
