<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Lead\LiveDayInjector;
use App\Context\Lead\LiveDayInjectStore;
use App\Context\Tree\OrderPool;
use Cycle\ORM\EntityManagerInterface;
use DateTimeZone;
use Doctrine\Common\Collections\Collection;

final readonly class OrderSwitch
{
    public function __construct(
        private PresetRepository $presets,
        private OrderPool $pool,
        private LiveDayInjector $liveDayInject,
        private LiveDayInjectStore $liveDayInjectStore,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @param Collection<int, Order> $orders
     */
    public function pause(Collection $orders, ?string $reason = null): void
    {
        foreach ($orders as $order) {
            $order->pause($this->clock->now(), $reason);
        }
        $this->close($orders);
    }

    /**
     * @param Collection<int, Order> $orders
     */
    public function finish(Collection $orders): void
    {
        foreach ($orders as $order) {
            $order->finish($this->clock->now());
        }
        $this->close($orders);
    }

    public function resume(Order $order): void
    {
        $order->resume($this->clock->now());
        $this->save($order);
        $this->schedule($order);
    }

    public function save(Order $order): void
    {
        $this->entityManager->persist($order);
        $this->entityManager->run();
        $this->publish($order);
    }

    public function schedule(Order $order): void
    {
        if ($order->isStock() || !$order->hasRoom()) {
            return;
        }
        $preset = $this->presets->findById($order->getPresetId());
        if ($preset instanceof Preset) {
            $this->liveDayInject->scheduleForOrder($order, $preset);
        }
    }

    /**
     * @param Collection<int, Order> $orders
     */
    private function close(Collection $orders): void
    {
        foreach ($orders as $order) {
            $this->entityManager->persist($order);
        }
        $this->entityManager->run();
        foreach ($orders as $order) {
            $this->publish($order);
            if (!$order->isStock()) {
                $this->liveDayInjectStore->cancelScheduledForOrder($order->getId());
            }
        }
    }

    private function publish(Order $order): void
    {
        $this->pool->publish($order, $this->clock->now()->setTimezone(new DateTimeZone('UTC')));
    }
}
