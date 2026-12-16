<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Context\Market\OrderMissingException;
use App\Context\Market\OrderRepository;
use App\Context\Market\PaymentModel;
use App\Context\Postback\PostbackDispatcher;
use App\Context\Postback\PostbackEvent;
use App\Context\User\User;
use App\Context\User\UserRole;
use App\Context\Wallet\SettlementPublisher;
use App\Context\Wallet\WalletLock;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class LeadConversionDesk
{
    public function __construct(
        private LeadRepository $leads,
        private OrderRepository $orders,
        private SettlementPublisher $settlements,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
        private PostbackDispatcher $postbacks,
        private WalletLock $lock,
        private UuidFactoryInterface $uuids,
    ) {}

    public function approve(User $actor, string $uuid): Lead
    {
        return $this->lock->hold([$uuid], function () use ($actor, $uuid): Lead {
            $lead = $this->ownedLead($actor, $uuid);
            $this->requireConvertible($lead);

            return $this->settleDeposit($lead, $actor->getId());
        });
    }

    /**
     * The CRM reported a label, a deposit, or both.
     *
     * Already-converted leads (deposit or reject) are left alone. A deposit on a sold lead sets
     * client_deposit and keeps status sold; only CPA publishes a settlement payout. Status-only
     * CRM updates are stored without changing placement. Returns null when nothing was written.
     */
    public function applyCrm(string $uuid, string $status, bool $deposit): ?Lead
    {
        return $this->lock->hold([$uuid], fn (): ?Lead => $this->report($uuid, $status, $deposit));
    }

    private function report(string $uuid, string $status, bool $deposit): ?Lead
    {
        $lead = $this->leads->findByUuid($uuid);
        if ($lead === null || $this->isConverted($lead)) {
            return null;
        }
        $status = trim($status);
        $nextStatus = $status !== '' ? $status : $lead->getClientStatus();
        $nextDeposit = $deposit || $lead->hasClientDeposit();
        $reportUnchanged = $nextStatus === $lead->getClientStatus() && $nextDeposit === $lead->hasClientDeposit();
        $reported = $lead->withClientReport($nextStatus, $nextDeposit, $this->clock);
        $sellerId = $lead->getSellerId();
        if ($nextDeposit && $sellerId !== null && $lead->getStatus() === LeadStatus::Sold) {
            return $this->settleDeposit($reported, $sellerId);
        }
        if ($reportUnchanged) {
            return null;
        }
        $this->leads->add($reported);
        $this->entityManager->run();

        return $reported;
    }

    /**
     * The CRM of the seller reported a deposit. Same as approving the lead, except nobody pressed the button.
     */
    public function approveFromCrm(string $uuid): ?Lead
    {
        $lead = $this->applyCrm($uuid, '', true);
        if ($lead === null || !$lead->hasClientDeposit()) {
            return null;
        }

        return $lead;
    }

    public function reject(User $actor, string $uuid, string $reason): Lead
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Reject reason is required');
        }

        return $this->lock->hold([$uuid], function () use ($actor, $uuid, $reason): Lead {
            $lead = $this->ownedLead($actor, $uuid);
            $this->requireConvertible($lead);
            $updated = $lead->withClientRejected(true, $this->clock);
            $this->leads->add($updated);
            $this->note($uuid, 'rejected', $reason, $actor->getId());
            $this->postbacks->lead(PostbackEvent::Converted, $updated);

            return $updated;
        });
    }

    /**
     * The partner takes a rejected lead back to the decision. Placement stays sold; the reject flag is lifted.
     */
    public function reopen(User $actor, string $uuid): Lead
    {
        if ($actor->getRole() === UserRole::Buyer) {
            throw new DomainException('Only the partner who bought the lead can request it again');
        }

        return $this->lock->hold([$uuid], function () use ($actor, $uuid): Lead {
            $lead = $this->ownedLead($actor, $uuid);
            if (!$lead->isClientRejected()) {
                throw new LeadStateException($lead->hasClientDeposit()
                    ? 'An approved lead cannot be requested again'
                    : 'Only a rejected lead can be requested again');
            }
            if ($lead->getStatus() !== LeadStatus::Sold) {
                throw new LeadStateException('Lead must be sold before conversion');
            }
            $updated = $lead->withClientRejected(false, $this->clock);
            $this->leads->add($updated);
            $this->note($uuid, LeadConversionNote::REOPENED, '', $actor->getId());
            $this->postbacks->lead(PostbackEvent::Converted, $updated);

            return $updated;
        });
    }

    private function note(string $uuid, string $outcome, string $reason, string $actorId): void
    {
        $this->entityManager->persist(new LeadConversionNote(
            $this->uuids->uuid4()->toString(),
            $uuid,
            $outcome,
            $reason,
            $actorId,
            $this->clock->now(),
        ));
        $this->entityManager->run();
    }

    private function settleDeposit(Lead $lead, string $actorId): Lead
    {
        $updated = $lead;
        if (!$updated->hasClientDeposit()) {
            $updated = $updated->withClientReport('', true, $this->clock);
        }
        // CPA pays on deposit; CPL already paid on its settlement event.
        if ($this->paymentModel($lead) === PaymentModel::Cpa) {
            $this->settlements->publishApproved($updated);
        }
        $this->leads->add($updated);
        $this->note($lead->getUuid(), 'approved', '', $actorId);
        $this->postbacks->lead(PostbackEvent::Converted, $updated);

        return $updated;
    }

    private function ownedLead(User $actor, string $uuid): Lead
    {
        $lead = $this->leads->findByUuid($uuid);
        if ($lead === null || $lead->getOrganizationId() !== $actor->getOrganizationId()) {
            throw new DomainException('Lead was not found');
        }
        if ($actor->getRole() === UserRole::Admin) {
            return $lead;
        }
        if ($actor->getRole() === UserRole::Partner && $lead->getSellerId() === $actor->getId()) {
            return $lead;
        }
        if ($actor->getRole() === UserRole::Buyer && $lead->getBuyerId() === $actor->getId()) {
            return $lead;
        }

        throw new DomainException('You cannot change this lead');
    }

    private function requireConvertible(Lead $lead): void
    {
        if ($lead->getStatus() !== LeadStatus::Sold) {
            throw new LeadStateException('Lead must be sold before conversion');
        }
        if ($this->isConverted($lead)) {
            throw new LeadStateException('Lead conversion was already recorded');
        }
        if ($lead->getOrderId() === null) {
            throw new DomainException('Lead has no order');
        }
        if ($this->orders->findById($lead->getOrderId()) === null) {
            throw new OrderMissingException('Order was not found');
        }
    }

    private function isConverted(Lead $lead): bool
    {
        return $lead->hasClientDeposit() || $lead->isClientRejected();
    }

    private function paymentModel(Lead $lead): ?PaymentModel
    {
        $orderId = $lead->getOrderId();
        if ($orderId === null) {
            return null;
        }
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return null;
        }

        return PaymentModel::from($order->getPaymentModel());
    }
}
