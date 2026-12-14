<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use Cycle\ORM\EntityManagerInterface;

final readonly class OrderExpiry
{
    private const string EARLIEST_ZONE_LEAD = '+14 hours';

    public function __construct(
        private OrderRepository $orders,
        private OrderSwitch $switch,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function finishOver(): int
    {
        $this->entityManager->clean(true);
        $now = $this->clock->now();
        $over = $this->orders->findUnfinishedDayOrders($now->modify(self::EARLIEST_ZONE_LEAD))
            ->filter(static fn (Order $order): bool => $order->isOver($now));
        if (!$over->isEmpty()) {
            $this->switch->finish($over);
        }

        return $over->count();
    }
}
