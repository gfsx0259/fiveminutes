<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Context\Market\Order;
use App\Context\Market\OrderMissingException;
use App\Context\Market\OrderRepository;
use App\Context\User\User;

final readonly class TeamOrders
{
    public function __construct(
        private TeamAssets $assets,
        private OrderRepository $orders,
        private TeamBudget $budget,
    ) {}

    /**
     * @return array<string, true>|null
     */
    public function visibleOrderIds(Seat $seat): ?array
    {
        return $this->assets->visibleIds($seat, AssetKind::Order);
    }

    public function sees(Seat $seat, ?string $orderId): bool
    {
        return $this->assets->sees($seat, AssetKind::Order, $orderId);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function present(Seat $seat, array $rows): array
    {
        return $this->assets->present($seat, AssetKind::Order, $rows);
    }

    public function unitForNewOrder(Seat $seat, ?string $requested): ?string
    {
        return $this->assets->unitForNew($seat, $requested, AssetKind::Order);
    }

    public function place(Seat $seat, Order $order, ?string $unitId): void
    {
        $this->assets->place($seat, AssetKind::Order, $order->getId(), $unitId, [
            'volume' => $order->getVolume(),
            'priceCents' => $order->getPriceCents(),
        ]);
    }

    public function placeForAccount(User $account, string $openedBy, Order $order, ?string $unitId): void
    {
        $this->assets->placeOn($account, $openedBy, AssetKind::Order, $order->getId(), $unitId, [
            'volume' => $order->getVolume(),
            'priceCents' => $order->getPriceCents(),
        ]);
    }

    public function move(Seat $seat, string $orderId, ?string $unitId): void
    {
        $account = $seat->getAccount();
        $order = $this->orders->findByPK($orderId);
        if (!$order instanceof Order || $order->getPartnerId() !== $account->getId()) {
            throw new OrderMissingException('Order not found');
        }

        $this->assets->move(
            $seat,
            AssetKind::Order,
            $orderId,
            $order->getCreatedAt(),
            $unitId,
            fn (?string $from, callable $write) => $this->budget->guard($account, function () use ($account, $unitId, $orderId, $from, $write): void {
                $this->budget->assertFits($account, $unitId, fn (): int => $this->budget->orderCommitmentCents($orderId), $from);
                $write();
            }),
        );
    }
}
