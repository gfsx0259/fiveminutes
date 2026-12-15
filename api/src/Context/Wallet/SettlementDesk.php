<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Context\Lead\Lead;
use App\Context\Lead\Placement;
use App\Context\Lead\PlacementRepository;
use App\Context\Market\OrganizationMarkup;
use App\Context\Market\PaymentModel;
use App\Context\Market\SaleSplit;
use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Value\Money;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class SettlementDesk
{
    public function __construct(
        private UserRepository $users,
        private OrganizationRepository $organizations,
        private OrganizationMarkup $markup,
        private WalletLedger $ledger,
        private WalletSettlementClaimRepository $claims,
        private Clock $clock,
        private EntityManagerInterface $entityManager,
        private WalletLock $lock,
        private PartnerFunds $funds,
        private PlacementRepository $placements,
    ) {}

    public function assertPartnerCanAfford(User $partner, Money $total): void
    {
        if (!$this->funds->covers($partner, $total)) {
            throw new InsufficientBalanceException('Your balance is not enough for this order');
        }
    }

    public function settleCplDelivered(Lead $lead): void
    {
        $sellerId = $this->sellerOf($lead, 'CPL settlement needs a sold lead');

        $this->lock->hold(
            [$sellerId, $lead->getBuyerId(), $lead->getOrganizationId()],
            fn () => $this->deliver($lead, $sellerId),
        );
    }

    public function settleCpaSold(Lead $lead): void
    {
        $sellerId = $this->sellerOf($lead, 'CPA partner charge needs a sold lead');

        $this->lock->hold([$sellerId], fn () => $this->charge($lead, $sellerId));
    }

    public function settleCpaApproved(Lead $lead): void
    {
        $sellerId = $this->sellerOf($lead, 'CPA approval needs a sold lead');

        $this->lock->hold([$lead->getBuyerId(), $lead->getOrganizationId()], function () use ($lead, $sellerId): void {
            if ($this->claims->exists($lead->getUuid(), SettlementKind::CpaApprovedPayout)) {
                return;
            }
            if (!$this->claims->exists($lead->getUuid(), SettlementKind::CpaPartnerCharge)) {
                throw new DomainException('CPA payout before partner charge');
            }

            $this->claim($lead, SettlementKind::CpaApprovedPayout);
            $this->payOut($lead, $this->agreed($lead, $sellerId));
            $this->ledger->flush();
        });
    }

    public function settleStockLead(Lead $sold, PaymentModel $model): Lead
    {
        $sellerId = $this->sellerOf($sold, 'Stock settlement needs a sold lead');
        if ($model === PaymentModel::Cpl) {
            $delivered = $sold->withDelivered(true, false, $this->clock);
            $this->deliver($delivered, $sellerId);

            return $delivered;
        }

        $this->charge($sold, $sellerId);

        return $sold;
    }

    private function deliver(Lead $lead, string $sellerId): void
    {
        if ($this->claims->exists($lead->getUuid(), SettlementKind::CplDelivered)) {
            return;
        }

        $this->claim($lead, SettlementKind::CplDelivered);
        $split = $this->agreed($lead, $sellerId);
        $this->debit($lead, $sellerId, $split);
        $this->payOut($lead, $split);
        $this->ledger->flush();
    }

    private function charge(Lead $lead, string $sellerId): void
    {
        if ($this->claims->exists($lead->getUuid(), SettlementKind::CpaPartnerCharge)) {
            return;
        }

        $this->claim($lead, SettlementKind::CpaPartnerCharge);
        $this->debit($lead, $sellerId, $this->agreed($lead, $sellerId));
        $this->ledger->flush();
    }

    private function claim(Lead $lead, SettlementKind $kind): void
    {
        $this->entityManager->persist(new WalletSettlementClaim($lead->getUuid(), $kind->value, $this->clock->now()));
    }

    private function debit(Lead $lead, string $sellerId, SaleSplit $split): void
    {
        $this->ledger->debitUser(
            $this->requireUser($sellerId),
            new Money($split->partnerPaysCents),
            TransactionKind::PartnerLeadCharge,
            $lead->getUuid(),
            $lead->getOrderId(),
        );
        $placement = $this->lock->fresh($this->placements, $lead->getUuid());
        if ($placement instanceof Placement) {
            $placement->rememberSplit($split->partnerPaysCents, $split->feeCents);
            $placement->charge($this->clock->now());
            $this->entityManager->persist($placement);
        }
    }

    private function payOut(Lead $lead, SaleSplit $split): void
    {
        $fee = $split->feeCents;
        $net = $split->buyerNetCents;
        if ($net > 0) {
            $this->ledger->creditUser(
                $this->requireUser($lead->getBuyerId()),
                new Money($net),
                TransactionKind::BuyerLeadCredit,
                $lead->getUuid(),
                $lead->getOrderId(),
            );
        }
        if ($fee > 0) {
            $this->ledger->creditOrganization(
                $this->requireOrganization($lead->getOrganizationId()),
                new Money($fee),
                TransactionKind::OrgPlatformFee,
                $lead->getUuid(),
                $lead->getOrderId(),
            );
        }
    }

    private function agreed(Lead $lead, string $sellerId): SaleSplit
    {
        $catalog = $lead->getPriceCents();
        $placement = $this->lock->fresh($this->placements, $lead->getUuid());
        if ($placement instanceof Placement && $placement->hasSplit()) {
            return SaleSplit::stored($catalog, (int) $placement->getPartnerPaysCents(), (int) $placement->getPlatformFeeCents());
        }
        if ($placement instanceof Placement && $placement->isCharged()) {
            return $this->markup->legacySplit($lead->getOrganizationId(), $sellerId, $catalog);
        }

        return $this->markup->quote($lead->getOrganizationId(), $sellerId, $lead->getBuyerId(), $catalog);
    }

    private function sellerOf(Lead $lead, string $message): string
    {
        $sellerId = $lead->getSellerId();
        if ($sellerId === null || $lead->getOrderId() === null) {
            throw new InvalidArgumentException($message);
        }

        return $sellerId;
    }

    private function requireUser(string $id): User
    {
        $user = $this->lock->fresh($this->users, $id);
        if (!$user instanceof User) {
            throw new DomainException('User was not found for settlement');
        }

        return $user;
    }

    private function requireOrganization(string $id): Organization
    {
        $organization = $this->lock->fresh($this->organizations, $id);
        if (!$organization instanceof Organization) {
            throw new DomainException('Organization was not found for settlement');
        }

        return $organization;
    }
}
