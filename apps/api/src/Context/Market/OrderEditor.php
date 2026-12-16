<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Lead\LiveDayInjector;
use App\Context\Lead\LiveDayInjectStore;
use App\Context\Team\AssetKind;
use App\Context\Team\TeamAssetRepository;
use App\Context\Team\TeamBudget;
use App\Context\Tree\OrderPool;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Context\Wallet\InsufficientBalanceException;
use App\Context\Wallet\SettlementDesk;
use App\Value\Money;
use Cycle\ORM\EntityManagerInterface;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;

final readonly class OrderEditor
{
    public function __construct(
        private Clock $clock,
        private OrderRepository $orders,
        private PresetRepository $presets,
        private UserRepository $users,
        private TeamAssetRepository $assets,
        private TeamBudget $budget,
        private SettlementDesk $settlement,
        private OrderPool $pool,
        private LiveDayInjector $liveDayInject,
        private LiveDayInjectStore $liveDayInjectStore,
        private EntityManagerInterface $entityManager,
        private OrganizationMarkup $markup,
    ) {}

    public function edit(User $actor, string $id, ?int $volume, ?string $opensAt, ?string $closesAt): Order
    {
        $order = $this->owned($actor, $id);
        $partner = $this->users->findByPK($order->getPartnerId());
        if (!$partner instanceof User) {
            throw new DomainException('Partner was not found');
        }
        $newVolume = $volume ?? $order->getVolume();

        $this->budget->guard($partner, function () use ($order, $partner, $newVolume, $opensAt, $closesAt): void {
            $extra = max(0, $newVolume - $order->getVolume());
            if ($extra > 0) {
                $this->assertFunded($order, $partner, $newVolume, $extra);
            }
            $order->edit($newVolume, $opensAt ?? $order->getOpensAt(), $closesAt ?? $order->getClosesAt(), $this->clock->now());
            $this->entityManager->persist($order);
            $this->entityManager->run();
        });
        $this->pool->publish($order, $this->clock->now()->setTimezone(new DateTimeZone('UTC')));
        if ($volume !== null) {
            $this->reschedule($order);
        }

        return $order;
    }

    private function assertFunded(Order $order, User $partner, int $newVolume, int $extra): void
    {
        $unitId = ($this->assets->byAssetOf($partner->getId(), AssetKind::Order)[$order->getId()] ?? null)?->getUnitId();
        $pays = $this->markup->partnerPaysCents($order->getOrganizationId(), $partner->getId(), $order->getPriceCents());
        $this->budget->assertFits($partner, $unitId, fn (): int => $extra * $pays);
        try {
            $this->settlement->assertPartnerCanAfford(
                $partner,
                new Money(($newVolume - $order->getSuppliedCount()) * $pays),
            );
        } catch (InsufficientBalanceException $exception) {
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }
    }

    private function reschedule(Order $order): void
    {
        if ($order->isStock()) {
            return;
        }
        $this->liveDayInjectStore->cancelScheduledForOrder($order->getId());
        $preset = $this->presets->findById($order->getPresetId());
        if ($preset instanceof Preset && $order->getStatus() === OrderStatus::InProgress && $order->hasRoom()) {
            $this->liveDayInject->scheduleForOrder($order, $preset);
        }
    }

    private function owned(User $actor, string $id): Order
    {
        $order = $this->orders->findById($id);
        if (!$order instanceof Order || $order->getOrganizationId() !== $actor->getOrganizationId()) {
            throw new OrderMissingException('Order was not found');
        }
        $owner = $actor->getRole() === UserRole::Partner && $order->getPartnerId() === $actor->getId();
        if (!$owner && $actor->getRole() !== UserRole::Admin) {
            throw new DomainException('Only the partner who opened the order can change it');
        }

        return $order;
    }
}
