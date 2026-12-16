<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Context\Market\Order;
use App\Context\Market\OrganizationMarkup;
use App\Context\Market\PaymentModel;
use App\Context\Market\StockPickQuote;
use App\Context\User\AccountStanding;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\Wallet\SettlementDesk;
use App\Context\Wallet\WalletLock;
use App\Value\Money;
use Cycle\Database\DatabaseProviderInterface;
use Cycle\ORM\EntityManagerInterface;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;

final readonly class StockFulfillment
{
    public function __construct(
        private PlacementRepository $placements,
        private UserRepository $users,
        private AccountStanding $standing,
        private OrganizationMarkup $markup,
        private SettlementDesk $settlement,
        private SaleBook $sales,
        private WalletLock $lock,
        private DatabaseProviderInterface $db,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function buy(Order $order, StockPickQuote $quote): int
    {
        $holders = [$order->getPartnerId(), $order->getOrganizationId()];
        foreach ($quote->picks as $pick) {
            $holders[] = $pick['lead']->getBuyerId();
        }
        /** @var list<Lead> $sold */
        $sold = $this->lock->hold(
            $holders,
            fn (): array => $this->db->database()->transaction(fn (): array => $this->write($order, $quote)),
        );
        foreach ($sold as $lead) {
            $this->sales->announce($lead, $order);
        }

        return count($sold);
    }

    /**
     * @return list<Lead>
     */
    private function write(Order $order, StockPickQuote $quote): array
    {
        $partner = $this->lock->fresh($this->users, $order->getPartnerId());
        if (!$partner instanceof User) {
            throw new DomainException('Partner was not found');
        }
        $this->standing->requireActive($partner);
        $due = 0;
        foreach ($quote->picks as $pick) {
            $due += $this->markup->partnerPaysCents($order->getOrganizationId(), $order->getPartnerId(), $pick['effectivePriceCents']);
        }
        $this->settlement->assertPartnerCanAfford($partner, new Money($due));
        $this->entityManager->persist($order);
        $this->entityManager->run();

        $at = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        $model = PaymentModel::from($order->getPaymentModel());
        $sold = [];
        foreach ($quote->picks as $pick) {
            $placement = $this->placements->lockByLead($pick['lead']->getUuid());
            if ($placement?->isSold() === true) {
                throw new InvalidArgumentException('Stock changed while the order was opening, try again');
            }
            $lead = $pick['lead']->withPreset($order->getPresetId())->sell($order->getPartnerId(), $order->getId(), $pick['effectivePriceCents'], $at);
            $placement ??= new Placement($lead->getUuid(), null, null, 0, null, $at);
            $placement->sell($order->getId(), $order->getPartnerId(), $pick['effectivePriceCents'], $at);
            $split = $this->markup->quote($order->getOrganizationId(), $order->getPartnerId(), $lead->getBuyerId(), $pick['effectivePriceCents']);
            $placement->rememberSplit($split->partnerPaysCents, $split->feeCents);
            $order->supply($at);
            $this->entityManager->persist($placement);
            $this->entityManager->persist($order);
            $this->entityManager->run();
            $sold[] = $this->settlement->settleStockLead($lead, $model);
        }

        return $sold;
    }
}
