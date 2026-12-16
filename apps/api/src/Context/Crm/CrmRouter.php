<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Lead\LeadEvent;
use App\Context\Lead\LeadRepository;
use App\Context\Market\OrderRepository;
use App\Context\Postback\PostbackEvent;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * Decides where a sold lead goes. The CRM is the seller's: the one connection that takes the payment model of the order,
 * the connection for every order, or none. Test leads are never pushed: a test lead is not a real person.
 */
final readonly class CrmRouter
{
    public function __construct(
        private LeadRepository $leads,
        private OrderRepository $orders,
        private CrmConnectionRepository $connections,
        private UuidFactoryInterface $uuids,
    ) {}

    public function route(LeadEvent $event): ?CrmJob
    {
        if ($event->name !== PostbackEvent::Sold->value || $event->isTest || $event->leadUuid === null) {
            return null;
        }
        $lead = $this->leads->findByUuid($event->leadUuid);
        $sellerId = $lead?->getSellerId();
        if ($lead === null || $sellerId === null) {
            return null;
        }
        $orderId = $lead->getOrderId();
        $model = $orderId === null ? null : $this->orders->findById($orderId)?->getPaymentModel();

        $chosen = null;
        foreach ($this->connections->findForAccount($sellerId) as $connection) {
            if (!$connection->isActive()) {
                continue;
            }
            if ($connection->getScope() === $model) {
                return $this->job($connection, $event->leadUuid);
            }
            if ($connection->getScope() === CrmConnection::SCOPE_ALL) {
                $chosen = $connection;
            }
        }

        return $chosen === null ? null : $this->job($chosen, $event->leadUuid);
    }

    private function job(CrmConnection $connection, string $leadUuid): CrmJob
    {
        return new CrmJob($this->uuids->uuid4()->toString(), $connection->getId(), $leadUuid, 0.0);
    }
}
