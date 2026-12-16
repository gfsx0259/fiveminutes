<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Lead\Lead;
use App\Context\Lead\LeadRepository;
use App\Context\Market\Order;
use App\Context\Market\OrderRepository;
use App\Context\Postback\PostbackRequest;
use App\Context\User\User;
use DateTimeInterface;
use Doctrine\Common\Collections\Collection;
use InvalidArgumentException;

final readonly class DeliveryBook
{
    public const int MAX_DAYS = 30;
    private const int MAX_TRIES = 20000;

    public function __construct(
        private AdminGate $gate,
        private CrmDeliveryRepository $deliveries,
        private CrmConnectionRepository $connections,
        private CrmAdapterRepository $adapters,
        private CrmConnectionKit $kit,
        private CrmMasker $masker,
        private LeadRepository $leads,
        private OrderRepository $orders,
        private CrmDuplicate $duplicates,
        private Clock $clock,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(User $admin, int $days): array
    {
        $this->gate->require($admin);
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new InvalidArgumentException('Days must be from 1 to ' . self::MAX_DAYS);
        }

        return $this->rows($admin->getOrganizationId(), $this->deliveries->pushesSince(
            $admin->getOrganizationId(),
            $this->clock->now()->modify('-' . $days . ' days'),
            self::MAX_TRIES,
        ));
    }

    /**
     * @param list<string> $leadUuids
     * @return list<array<string, mixed>>
     */
    public function of(string $organizationId, array $leadUuids): array
    {
        return $this->rows($organizationId, $this->deliveries->pushesOfLeads($organizationId, $leadUuids));
    }

    /**
     * @param Collection<int, CrmDelivery> $tries newest first
     * @return list<array<string, mixed>>
     */
    private function rows(string $organizationId, Collection $tries): array
    {
        $byLead = [];
        foreach ($tries as $try) {
            $byLead[(string) $try->leadUuid][] = $try;
        }
        if ($byLead === []) {
            return [];
        }
        $connections = [];
        foreach ($this->connections->findByIds(array_values(array_unique($tries->map(static fn (CrmDelivery $try): string => $try->connectionId)->toArray()))) as $connection) {
            $connections[$connection->getId()] = $connection;
        }
        $adapters = [];
        foreach ($this->adapters->findForOrganization($organizationId) as $adapter) {
            $adapters[$adapter->getId()] = $adapter;
        }
        $leads = [];
        foreach ($this->leads->findByUuids(array_map('strval', array_keys($byLead))) as $lead) {
            $leads[$lead->getUuid()] = $lead;
        }
        $orders = [];
        foreach ($this->orders->findByOrganization($organizationId) as $order) {
            $orders[$order->getId()] = $order;
        }

        $rows = [];
        foreach ($byLead as $leadUuid => $leadTries) {
            $newest = $leadTries[0];
            $connection = $connections[$newest->connectionId] ?? null;
            $adapter = $connection === null ? null : ($adapters[$connection->getAdapterId()] ?? null);
            $secrets = $connection !== null && $adapter !== null ? $this->kit->secrets($adapter, $connection) : [];
            $rows[] = $this->row((string) $leadUuid, $leadTries, $connection, $adapter, $leads[(string) $leadUuid] ?? null, $orders, $secrets);
        }

        return $rows;
    }

    /**
     * @param non-empty-list<CrmDelivery> $tries newest first
     * @param array<string, Order> $orders
     * @param list<string> $secrets
     * @return array<string, mixed>
     */
    private function row(string $leadUuid, array $tries, ?CrmConnection $connection, ?CrmAdapter $adapter, ?Lead $lead, array $orders, array $secrets): array
    {
        $newest = $tries[0];
        $request = $this->masker->request(new PostbackRequest($newest->method, $newest->url, $newest->headers, $newest->body), $secrets);
        $order = $lead?->getOrderId() === null ? null : ($orders[$lead->getOrderId()] ?? null);
        $externalId = '';
        foreach ($tries as $try) {
            if ($try->externalId !== '') {
                $externalId = $try->externalId;
                break;
            }
        }

        return [
            'id' => $leadUuid,
            'at' => $this->millis($newest->createdAt),
            'leadId' => $leadUuid,
            'partnerId' => $connection?->getAccountId() ?? '',
            'buyerId' => $lead?->getBuyerId() ?? '',
            'country' => $lead?->getCountry() ?? '',
            'vertical' => $lead?->getVertical() ?? '',
            'model' => strtoupper($order?->getPaymentModel() ?? ($connection?->getScope() === CrmConnection::SCOPE_CPA ? 'cpa' : 'cpl')),
            'adapter' => $adapter?->getName() ?? '',
            'status' => $this->status($newest),
            'durationMs' => $newest->durationMs,
            'attempts' => array_map(
                fn (CrmDelivery $try): array => [
                    'at' => $this->millis($try->createdAt),
                    'status' => $try->responseCode ?? 0,
                    'durationMs' => $try->durationMs,
                    'error' => $try->error === '' ? null : $this->masker->text($try->error, $secrets),
                ],
                array_reverse($tries),
            ),
            'request' => [
                'method' => $request->method,
                'url' => $request->url,
                'headers' => (object) $request->headers,
                'body' => $request->body,
            ],
            'response' => [
                'status' => $newest->responseCode ?? 0,
                'body' => $this->masker->text($newest->responseBody, $secrets),
            ],
            'error' => $newest->error === '' ? null : $this->masker->text($newest->error, $secrets),
            'crmLeadId' => $externalId === '' ? null : $externalId,
        ];
    }

    private function status(CrmDelivery $newest): string
    {
        return match ($newest->status) {
            CrmDelivery::SENT => 'delivered',
            CrmDelivery::RETRY, CrmDelivery::HELD => 'retrying',
            default => $this->duplicates->in($newest) ? 'duplicate' : 'failed',
        };
    }

    private function millis(DateTimeInterface $at): int
    {
        return $at->getTimestamp() * 1000 + (int) $at->format('v');
    }
}
