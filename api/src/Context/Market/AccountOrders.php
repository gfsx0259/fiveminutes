<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\User\AccountStanding;
use App\Context\User\User;
use App\Context\Wallet\PartnerFunds;
use Doctrine\Common\Collections\ArrayCollection;

final readonly class AccountOrders
{
    public const string ACCOUNT = 'account';
    public const string BALANCE = 'balance';

    public function __construct(
        private OrderRepository $orders,
        private OrderSwitch $switch,
        private PartnerFunds $funds,
        private AccountStanding $standing,
        private CompanyRepository $companies,
        private Notifier $notifier,
        private AdminJournal $journal,
        private Clock $clock,
        private OrganizationMarkup $markup,
    ) {}

    public function stop(User $partner, string $reason): int
    {
        $orders = $this->orders->findInProgressOf($partner->getId());
        if ($orders->isEmpty()) {
            return 0;
        }
        $this->switch->pause($orders, $reason);

        return $orders->count();
    }

    public function release(User $partner, string $reason): int
    {
        if (!$this->standing->isActive($partner)) {
            return 0;
        }
        $available = $this->funds->availableCents($partner);
        $resumed = 0;
        foreach ($this->orders->findPausedOf($partner->getId(), $reason) as $order) {
            if ($order->isOver($this->clock->now())) {
                $this->switch->finish(new ArrayCollection([$order]));
            } elseif ($this->nextLeadCents($order) > $available) {
                $order->keepPaused($this->clock->now(), self::BALANCE);
                $this->switch->save($order);
            } else {
                $this->switch->resume($order);
                ++$resumed;
            }
        }

        return $resumed;
    }

    public function stopUnpaid(User $partner): int
    {
        $available = $this->funds->availableCents($partner);
        $orders = $this->orders->findInProgressOf($partner->getId())
            ->filter(fn (Order $order): bool => $this->nextLeadCents($order) > $available);
        $count = $orders->count();
        if ($count === 0) {
            return 0;
        }
        $left = $this->dollars($available);
        $company = $this->companies->findByAccount($partner->getId());
        $this->notifier->tell(
            $partner,
            NoticeKind::OrderStopped,
            $count === 1 ? 'Your order is paused: the balance is too low' : sprintf('%d orders are paused: the balance is too low', $count),
            sprintf('%s is left and it does not cover the next lead. Top up the balance, then resume the orders on the My orders page.', $left),
            '/balance',
        );
        $this->journal->system(
            $partner->getOrganizationId(),
            EventCategory::Money,
            sprintf('Paused %d %s: %s left does not cover the next lead', $count, $count === 1 ? 'order' : 'orders', $left),
            new EventTarget('account', $partner->getId(), $company?->getName() ?? $partner->getEmail()),
        );
        $this->switch->pause($orders, self::BALANCE);

        return $count;
    }

    public function requireSellable(User $partner, Order $order): void
    {
        $this->standing->requireActive($partner);
        if ($order->isOver($this->clock->now())) {
            throw new OrderStateException('The day of this order is over, open a new order');
        }
        $available = $this->funds->availableCents($partner);
        $price = $this->nextLeadCents($order);
        if ($available < $price) {
            throw new OrderStateException(sprintf(
                'Top up the balance first: one lead of this order costs %s and %s is available',
                $this->dollars($price),
                $this->dollars($available),
            ));
        }
    }

    private function nextLeadCents(Order $order): int
    {
        return $this->markup->partnerPaysCents($order->getOrganizationId(), $order->getPartnerId(), $order->getPriceCents());
    }

    private function dollars(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }
}
