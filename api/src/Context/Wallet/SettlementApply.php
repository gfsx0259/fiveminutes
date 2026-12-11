<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Context\Lead\Lead;
use App\Context\Lead\LeadRepository;
use Cycle\ORM\EntityManagerInterface;
use DomainException;

final readonly class SettlementApply
{
    public function __construct(
        private SettlementDesk $desk,
        private LeadRepository $leads,
        private Clock $clock,
        private EntityManagerInterface $entityManager,
    ) {}

    public function apply(SettlementPayload $payload): void
    {
        $this->entityManager->clean(true);
        $lead = $this->leads->findByUuid($payload->leadUuid);
        if ($lead === null) {
            throw new DomainException('Lead was not found for settlement');
        }
        $this->assertMatches($lead->getUuid(), $payload, $lead->getOrganizationId(), $lead->getBuyerId(), $lead->getSellerId(), $lead->getOrderId(), $lead->getPriceCents());

        match ($payload->kind) {
            SettlementEvent::CplDelivered => $this->applyCpl($lead),
            SettlementEvent::CpaSold => $this->desk->settleCpaSold($lead),
            SettlementEvent::CpaApproved => $this->desk->settleCpaApproved($lead),
        };
    }

    private function applyCpl(Lead $lead): void
    {
        $this->desk->settleCplDelivered($lead);
        // CPL money event is separate from delivery: mark delivered, keep status sold.
        $this->leads->add($lead->withDelivered(true, false, $this->clock));
    }

    private function assertMatches(
        string $leadUuid,
        SettlementPayload $payload,
        string $organizationId,
        string $buyerId,
        ?string $sellerId,
        ?string $orderId,
        int $priceCents,
    ): void {
        if ($leadUuid !== $payload->leadUuid) {
            throw new DomainException('Lead uuid mismatch');
        }
        if ($organizationId !== $payload->organizationId
            || $buyerId !== $payload->buyerId
            || $sellerId !== $payload->partnerId
            || $orderId !== $payload->orderId
            || $priceCents !== $payload->catalogCents) {
            throw new DomainException('Settlement payload does not match stored lead');
        }
    }
}
