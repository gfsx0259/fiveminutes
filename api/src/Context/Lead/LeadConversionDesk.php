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
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class LeadConversionDesk
{
    public function __construct(
        private LeadRepository $leads,
        private OrderRepository $orders,
        private SettlementPublisher $settlements,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
        private PostbackDispatcher $postbacks,
    ) {}

    public function approve(User $actor, string $uuid): Lead
    {
        $lead = $this->ownedLead($actor, $uuid);
        $this->requireCpaSold($lead);

        return $this->settleApproved($lead, $actor->getId());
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
        $lead = $this->ownedLead($actor, $uuid);
        $this->requireCpaSold($lead);
        $updated = $lead->withStatus(LeadStatus::Rejected, $this->clock);
        $this->leads->add($updated);
        $this->entityManager->persist(new LeadConversionNote(
            $uuid,
            LeadStatus::Rejected->value,
            $reason,
            $actor->getId(),
            $this->clock->now(),
        ));
        $this->entityManager->run();
        $this->postbacks->lead(PostbackEvent::Converted, $updated);

        return $updated;
    }

    private function settleApproved(Lead $lead, string $actorId): Lead
    {
        $updated = $lead->withStatus(LeadStatus::Approved, $this->clock);
        if (!$updated->hasClientDeposit()) {
            $updated = $updated->withClientReport('', true, $this->clock);
        }
        $this->settlements->publishApproved($updated);
        $this->leads->add($updated);
        $this->entityManager->persist(new LeadConversionNote(
            $lead->getUuid(),
            LeadStatus::Approved->value,
            '',
            $actorId,
            $this->clock->now(),
        ));
        $this->entityManager->run();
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
            throw new DomainException('Lead must be sold before conversion');
        }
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