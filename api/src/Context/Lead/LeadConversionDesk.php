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
            $this->requireCpaSold($lead);

            return $this->settleApproved($lead, $actor->getId());
        });
    }

    /**
     * The CRM reported a label, a deposit, or both.
     *
     * A lead that is already approved, or already has a deposit, is left alone: later polls do not
     * change the label and do not pay again. A deposit on a sold CPA lead approves it. Any other
     * deposit is only remembered. Returns null when nothing was written.
     */
    public function applyCrm(string $uuid, string $status, bool $deposit): ?Lead
    {
        return $this->lock->hold([$uuid], fn (): ?Lead => $this->report($uuid, $status, $deposit));
    }

    private function report(string $uuid, string $status, bool $deposit): ?Lead
    {
        $lead = $this->leads->findByUuid($uuid);
        if ($lead === null || $this->crmClosed($lead)) {
            return null;
        }
        $status = trim($status);
        $nextStatus = $status !== '' ? $status : $lead->getClientStatus();
        $nextDeposit = $deposit || $lead->hasClientDeposit();
        if ($nextStatus === $lead->getClientStatus() && $nextDeposit === $lead->hasClientDeposit()) {
            return null;
        }
        $reported = $lead->withClientReport($nextStatus, $nextDeposit, $this->clock);
        $sellerId = $lead->getSellerId();
        if (!$deposit || $sellerId === null) {
            $this->leads->add($reported);
            $this->entityManager->run();

            return $reported;
        }
        try {
            $this->requireCpaSold($lead);
        } catch (DomainException) {
            $this->leads->add($reported);
            $this->entityManager->run();

            return $reported;
        }

        return $this->settleApproved($reported, $sellerId);
    }

    /**
     * The CRM of the seller reported a deposit. Same as the seller approving the lead, except nobody pressed the button.
     * A lead that is no longer sold, or is not CPA, is left alone: returns null.
     */
    public function approveFromCrm(string $uuid): ?Lead
    {
        $lead = $this->applyCrm($uuid, '', true);
        if ($lead === null || $lead->getStatus() !== LeadStatus::Approved) {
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
            $this->requireCpaSold($lead);
            $updated = $lead->withStatus(LeadStatus::Rejected, $this->clock);
            $this->leads->add($updated);
            $this->note($uuid, LeadStatus::Rejected->value, $reason, $actor->getId());
            $this->postbacks->lead(PostbackEvent::Converted, $updated);

            return $updated;
        });
    }

    public function reopen(User $actor, string $uuid): Lead
    {
        if ($actor->getRole() === UserRole::Buyer) {
            throw new DomainException('Only the partner who bought the lead can request it again');
        }

        return $this->lock->hold([$uuid], function () use ($actor, $uuid): Lead {
            $lead = $this->ownedLead($actor, $uuid);
            if ($lead->getStatus() !== LeadStatus::Rejected) {
                throw new LeadStateException($lead->getStatus() === LeadStatus::Approved
                    ? 'An approved lead cannot be requested again'
                    : 'Only a rejected lead can be requested again');
            }
            $this->requireCpa($lead);
            $updated = $lead->withStatus(LeadStatus::Sold, $this->clock)->withPartnerDelivery(
                $lead->isDelivered(),
                $lead->hasDeliveryError(),
                $lead->getClientStatus(),
                false,
                $this->clock,
            );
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

    private function settleApproved(Lead $lead, string $actorId): Lead
    {
        $updated = $lead->withStatus(LeadStatus::Approved, $this->clock);
        if (!$updated->hasClientDeposit()) {
            $updated = $updated->withClientReport('', true, $this->clock);
        }
        $this->settlements->publishApproved($updated);
        $this->leads->add($updated);
        $this->note($lead->getUuid(), LeadStatus::Approved->value, '', $actorId);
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

    private function crmClosed(Lead $lead): bool
    {
        return $lead->getStatus() === LeadStatus::Approved || $lead->hasClientDeposit();
    }

    private function requireCpaSold(Lead $lead): void
    {
        if ($lead->getStatus() !== LeadStatus::Sold) {
            throw new LeadStateException('Lead must be sold before conversion');
        }
        $this->requireCpa($lead);
    }

    private function requireCpa(Lead $lead): void
    {
        $orderId = $lead->getOrderId();
        if ($orderId === null) {
            throw new DomainException('Lead has no order');
        }
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            throw new OrderMissingException('Order was not found');
        }
        if (PaymentModel::from($order->getPaymentModel()) !== PaymentModel::Cpa) {
            throw new DomainException('Conversion is only for CPA leads');
        }
    }
}
