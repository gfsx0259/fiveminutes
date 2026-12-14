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
        $this->requireConvertible($lead);

        return $this->settleDeposit($lead, $actor->getId());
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
        $lead = $this->ownedLead($actor, $uuid);
        $this->requireConvertible($lead);
        $updated = $lead->withClientRejected(true, $this->clock);
        $this->leads->add($updated);
        $this->entityManager->persist(new LeadConversionNote(
            $uuid,
            'rejected',
            $reason,
            $actor->getId(),
            $this->clock->now(),
        ));
        $this->entityManager->run();
        $this->postbacks->lead(PostbackEvent::Converted, $updated);

        return $updated;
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
        $this->entityManager->persist(new LeadConversionNote(
            $lead->getUuid(),
            'approved',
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

    private function requireConvertible(Lead $lead): void
    {
        if ($lead->getStatus() !== LeadStatus::Sold) {
            throw new DomainException('Lead must be sold before conversion');
        }
        if ($this->isConverted($lead)) {
            throw new DomainException('Lead conversion was already recorded');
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
