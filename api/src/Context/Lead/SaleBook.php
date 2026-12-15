<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Context\Market\AccountOrders;
use App\Context\Market\Order;
use App\Context\Market\OrganizationMarkup;
use App\Context\Market\OrderRepository;
use App\Context\Market\OrderSwitch;
use App\Context\Market\PaymentModel;
use App\Context\Market\Permit;
use App\Context\Postback\PostbackDispatcher;
use App\Context\Postback\PostbackEvent;
use App\Context\Tree\OrderPool;
use App\Context\Tree\Pick;
use App\Context\User\AccountStanding;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\Wallet\PartnerFunds;
use App\Context\Wallet\SettlementPublisher;
use App\Context\Wallet\WalletLock;
use App\Value\Money;
use Cycle\Database\DatabaseProviderInterface;
use Cycle\ORM\EntityManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;

final readonly class SaleBook
{
    private const int FORGOTTEN_AFTER_SECONDS = 60;

    public function __construct(
        private OrderRepository $orders,
        private PlacementRepository $placements,
        private UserRepository $users,
        private LeadRepository $leads,
        private Permit $permits,
        private PartnerFunds $funds,
        private OrganizationMarkup $markup,
        private AccountStanding $standing,
        private AccountOrders $accounts,
        private OrderSwitch $switch,
        private OrderPool $pool,
        private WalletLock $lock,
        private DatabaseProviderInterface $db,
        private EntityManagerInterface $entityManager,
        private SettlementPublisher $settlements,
        private PostbackDispatcher $postbacks,
        private Clock $clock,
    ) {}

    public function sell(Lead $lead, string $orderId, DateTimeImmutable $at, ?Pick $pick = null): Deal
    {
        $this->entityManager->clean(true);
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return new Deal(DealOutcome::OrderClosed, $lead, $orderId);
        }
        $this->entityManager->clean(true);

        return $this->lock->hold(
            [$order->getPartnerId()],
            fn (): Deal => $this->db->database()->transaction(fn (): Deal => $this->write($lead, $orderId, $at, $pick)),
        );
    }

    public function conclude(Deal $deal, DateTimeImmutable $at): void
    {
        $order = $deal->order;
        if ($deal->isSold() && $order !== null) {
            $this->announce($deal->lead, $order);
        } elseif ($deal->outcome === DealOutcome::OrderClosed) {
            match (true) {
                $order === null => $this->pool->forget($deal->lead->getOrganizationId(), $deal->orderId),
                $order->hasRoom() && $order->isOver($at) => $this->switch->finish(new ArrayCollection([$order])),
                default => $this->pool->publish($order, $at),
            };
        } elseif ($deal->outcome === DealOutcome::AccountStopped && $deal->partner !== null) {
            $this->accounts->stop($deal->partner, AccountOrders::ACCOUNT);
        }

        $partner = $deal->partner === null ? null : $this->lock->fresh($this->users, $deal->partner->getId());
        if ($partner instanceof User && ($deal->isSold() || $deal->outcome === DealOutcome::NotEnoughMoney)) {
            $this->accounts->stopUnpaid($partner);
        }
    }

    public function announce(Lead $sold, Order $order): void
    {
        $this->pool->publish($order, $this->clock->now()->setTimezone(new DateTimeZone('UTC')));
        $this->leads->add($sold);
        $placement = $this->placements->findByLead($sold->getUuid());
        if ($placement === null || !$placement->isSold() || $placement->isAnnounced()) {
            return;
        }
        if (!$placement->isCharged()) {
            $this->settlements->publishMatched($sold, $order);
        }
        if ($this->postbacks->lead(PostbackEvent::Sold, $sold->withStatus(LeadStatus::Sold, $this->clock))) {
            $placement->announce($this->clock->now());
            $this->entityManager->persist($placement);
            $this->entityManager->run();
        }
    }

    public function announceForgotten(int $limit = 500): int
    {
        $this->entityManager->clean(true);
        $announced = 0;
        $before = $this->clock->now()->modify('-' . self::FORGOTTEN_AFTER_SECONDS . ' seconds');
        foreach ($this->placements->unannounced($before, $limit) as $placement) {
            $lead = $this->leads->findByUuid($placement->getLeadUuid());
            $order = $this->orders->findById((string) $placement->getOrderId());
            if ($lead === null || $order === null) {
                continue;
            }
            $this->announce($lead->getSellerId() === null ? $this->restore($lead, $placement, $order) : $lead, $order);
            ++$announced;
        }

        return $announced;
    }

    public function restore(Lead $lead, Placement $placement, Order $order): Lead
    {
        $soldAt = $placement->getSoldAt();
        if ($soldAt === null || $placement->getSellerId() === null || $placement->getOrderId() === null) {
            return $lead;
        }
        $sold = $lead->withPreset($order->getPresetId())->sell(
            $placement->getSellerId(),
            $placement->getOrderId(),
            $placement->getPriceCents(),
            DateTimeImmutable::createFromInterface($soldAt)->setTimezone(new DateTimeZone('UTC')),
        );

        return $order->isStock() && $placement->isCharged() && PaymentModel::from($order->getPaymentModel()) === PaymentModel::Cpl
            ? $sold->withDelivered(true, false, $this->clock)
            : $sold;
    }

    private function write(Lead $lead, string $orderId, DateTimeImmutable $at, ?Pick $pick): Deal
    {
        $order = $this->orders->lockById($orderId);
        if ($order === null || !$order->hasRoom() || $order->isOver($at) || $order->getOrganizationId() !== $lead->getOrganizationId()) {
            return new Deal(DealOutcome::OrderClosed, $lead, $orderId, $order);
        }
        $placement = $this->placements->lockByLead($lead->getUuid());
        if ($placement?->isSold() === true) {
            return new Deal(DealOutcome::LeadTaken, $lead, $orderId, $order);
        }
        $partner = $this->users->findByPK($order->getPartnerId());
        if (!$partner instanceof User || !$this->standing->isActive($partner)) {
            return new Deal(DealOutcome::AccountStopped, $lead, $orderId, $order, $partner);
        }
        if (!$this->funds->covers($partner, new Money($this->markup->partnerPaysCents($lead->getOrganizationId(), $partner->getId(), $order->getPriceCents())))) {
            return new Deal(DealOutcome::NotEnoughMoney, $lead, $orderId, $order, $partner);
        }

        $sold = $lead->withPreset($order->getPresetId())->sell($partner->getId(), $order->getId(), $order->getPriceCents(), $at);
        $order->supply($at);
        $this->entityManager->persist($order);
        $this->entityManager->persist($this->placed($placement, $sold, $at));
        if ($pick !== null) {
            $this->permits->consume($sold, $pick);
        }
        $this->entityManager->run();

        return new Deal(DealOutcome::Sold, $sold, $orderId, $order, $partner);
    }

    private function placed(?Placement $placement, Lead $sold, DateTimeImmutable $at): Placement
    {
        if ($placement === null) {
            $placement = new Placement($sold->getUuid(), $sold->getOrderId(), $sold->getSellerId(), $sold->getPriceCents(), $at, $at);
        } else {
            $placement->sell((string) $sold->getOrderId(), (string) $sold->getSellerId(), $sold->getPriceCents(), $at);
        }
        $split = $this->markup->quote($sold->getOrganizationId(), (string) $sold->getSellerId(), $sold->getBuyerId(), $sold->getPriceCents());
        $placement->rememberSplit($split->partnerPaysCents, $split->feeCents);

        return $placement;
    }
}
