<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Lead\StockFulfillment;
use App\Context\User\AccountStanding;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Context\Wallet\InsufficientBalanceException;
use App\Context\Wallet\SettlementDesk;
use App\Value\Money;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class OrderDesk
{
    public function __construct(
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private PresetRepository $presets,
        private OrderRepository $orders,
        private StockFulfillment $stock,
        private UserRepository $users,
        private SettlementDesk $settlement,
        private OrganizationShelfAge $shelfAge,
        private StockPickPlan $pickPlan,
        private OrderSwitch $switch,
        private AccountOrders $accounts,
        private AccountStanding $standing,
        private AdminJournal $journal,
        private OrganizationMarkup $markup,
    ) {}

    public function open(
        User $partner,
        string $presetId,
        string $geo,
        int $volume,
        int $priceCents,
        string $paymentModel,
        bool $stock,
        ?DateTimeImmutable $serviceOn,
        string $opensAt,
        string $closesAt,
        ?string $stockLeadGender = null,
        ?StockPickPreference $stockPick = null,
        string $timezone = 'UTC',
        array $meta = [],
    ): Order {
        $stockPick ??= StockPickPreference::default();
        if ($partner->getRole() !== UserRole::Partner) {
            throw new DomainException('Only a partner can open an order');
        }
        $preset = $this->preset($partner, $presetId);
        if ($geo !== $preset->getCountry()) {
            throw new InvalidArgumentException('Geo must be the preset country');
        }
        $model = PaymentModel::from($paymentModel);
        if ($preset->getPaymentModel() !== $model->value) {
            throw new InvalidArgumentException('Payment model does not match the preset');
        }
        $base = $preset->getBasePriceCents();
        if ($stock) {
            $priceCents = $base;
        } else {
            $price = new Money($priceCents);
            if ($price->isBelow(new Money($base))) {
                throw new InvalidArgumentException('Price cannot be below the preset base price');
            }
        }
        $quote = null;
        if ($stock) {
            $policy = $this->shelfAge->forOrganization($partner->getOrganizationId());
            $quote = $this->pickPlan->quote(
                $partner->getOrganizationId(),
                $preset,
                $volume,
                $policy,
                $stockLeadGender,
                $stockPick,
            );
        }

        $freshPartner = $this->users->findByPK($partner->getId());
        if (!$freshPartner instanceof User) {
            throw new DomainException('Partner was not found');
        }
        $stock ? $this->standing->requireActive($freshPartner) : $this->standing->requireNotBlocked($freshPartner);
        $this->requireFunds($freshPartner, $this->dueCents($freshPartner, $priceCents, $volume, $quote));

        $order = new Order(
            $this->uuids->uuid4()->toString(),
            $partner->getOrganizationId(),
            $partner->getId(),
            $preset->getId(),
            $geo,
            $volume,
            $priceCents,
            $model->value,
            $stock,
            $stock ? null : $this->day($serviceOn),
            $opensAt,
            $closesAt,
            0,
            OrderStatus::InProgress->value,
            $this->clock->now(),
            $this->clock->now(),
            $stock ? $stockPick->priority->value : null,
            $stock ? $stockPick->zoneId : null,
            $stock ? 'UTC' : $timezone,
            $meta,
        );
        if ($quote !== null) {
            $this->stock->buy($order, $quote);

            return $order;
        }
        if ($order->isOver($this->clock->now())) {
            throw new InvalidArgumentException('This day is already over in ' . $timezone);
        }
        if (!$this->standing->isActive($freshPartner)) {
            $order->pause($this->clock->now(), AccountOrders::ACCOUNT);
        }
        $this->switch->save($order);
        $this->switch->schedule($order);

        return $order;
    }

    public function pause(User $actor, string $id): Order
    {
        $order = $this->owned($actor, $id);
        if ($order->getStatus() === OrderStatus::InProgress) {
            $this->recordByAdmin($actor, $order, 'Paused an order', OrderStatus::Paused);
        }
        $this->switch->pause(new ArrayCollection([$order]));

        return $order;
    }

    public function resume(User $actor, string $id): Order
    {
        $order = $this->owned($actor, $id);
        if ($order->getStatus() === OrderStatus::Paused) {
            $this->accounts->requireSellable($this->partnerOf($order), $order);
            $this->recordByAdmin($actor, $order, 'Resumed an order', OrderStatus::InProgress);
        }
        $this->switch->resume($order);

        return $order;
    }

    public function finish(User $actor, string $id): Order
    {
        $order = $this->owned($actor, $id);
        if ($order->getStatus() !== OrderStatus::Finished) {
            $this->recordByAdmin($actor, $order, 'Finished an order', OrderStatus::Finished);
        }
        $this->switch->finish(new ArrayCollection([$order]));

        return $order;
    }

    private function dueCents(User $partner, int $priceCents, int $volume, ?StockPickQuote $quote): int
    {
        if ($quote === null) {
            return $this->markup->partnerPaysCents($partner->getOrganizationId(), $partner->getId(), $priceCents) * $volume;
        }
        $due = 0;
        foreach ($quote->picks as $pick) {
            $due += $this->markup->partnerPaysCents($partner->getOrganizationId(), $partner->getId(), $pick['effectivePriceCents']);
        }

        return $due;
    }

    private function requireFunds(User $partner, int $cents): void
    {
        try {
            $this->settlement->assertPartnerCanAfford($partner, new Money($cents));
        } catch (InsufficientBalanceException $exception) {
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }
    }

    private function partnerOf(Order $order): User
    {
        $partner = $this->users->findByPK($order->getPartnerId());

        return $partner instanceof User ? $partner : throw new DomainException('Partner was not found');
    }

    private function recordByAdmin(User $actor, Order $order, string $message, OrderStatus $next): void
    {
        if ($actor->getRole() !== UserRole::Admin) {
            return;
        }
        $this->journal->record(
            $actor,
            EventCategory::Marketplace,
            $message,
            new EventTarget('order', $order->getId(), strtoupper($order->getPaymentModel()) . ' ' . $order->getGeo() . ' · ' . substr($order->getId(), 0, 8)),
            [['field' => 'Status', 'from' => $order->getStatus()->value, 'to' => $next->value]],
        );
    }

    private function preset(User $partner, string $presetId): Preset
    {
        $preset = $this->presets->findById($presetId);
        if (!$preset instanceof Preset || $preset->getOrganizationId() !== $partner->getOrganizationId()) {
            throw new PresetMissingException('Preset was not found');
        }
        $preset->assertOpen();

        return $preset;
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

    private function day(?DateTimeImmutable $serviceOn): DateTimeImmutable
    {
        if (!$serviceOn instanceof DateTimeImmutable) {
            throw new InvalidArgumentException('Date must look like 2026-11-16');
        }
        $day = $serviceOn->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
        $now = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        $today = $now->format('Y-m-d');
        $tomorrow = $now->modify('+1 day')->format('Y-m-d');
        if ($day !== $today && $day !== $tomorrow) {
            throw new InvalidArgumentException('Order date must be today or tomorrow');
        }

        return $serviceOn;
    }
}
