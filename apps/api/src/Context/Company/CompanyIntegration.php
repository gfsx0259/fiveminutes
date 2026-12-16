<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Crm\CrmAdapter;
use App\Context\Crm\CrmAdapterRepository;
use App\Context\Crm\CrmConnection;
use App\Context\Crm\CrmConnectionRepository;
use App\Context\Crm\CrmDelivery;
use App\Context\Crm\CrmDeliveryRepository;

final readonly class CompanyIntegration
{
    private const int RECENT = 3;
    private const array ADDRESS_FIELDS = ['url', 'endpoint', 'domain', 'host', 'api_url', 'base_url'];

    public function __construct(
        private CrmConnectionRepository $connections,
        private CrmAdapterRepository $adapters,
        private CrmDeliveryRepository $deliveries,
        private Millis $millis,
    ) {}

    /**
     * @return array<string, array<string, mixed>> the CRM card of every partner that has a connection, by account id
     */
    public function crmByAccount(string $organizationId): array
    {
        $names = [];
        $schemas = [];
        foreach ($this->adapters->findForOrganization($organizationId) as $adapter) {
            $names[$adapter->getId()] = $adapter->getName();
            $schemas[$adapter->getId()] = $adapter;
        }
        $byAccount = [];
        $ids = [];
        foreach ($this->connections->findByOrganization($organizationId) as $connection) {
            $byAccount[$connection->getAccountId()][] = $connection;
            $ids[] = $connection->getId();
        }
        $recent = [];
        foreach ($this->deliveries->latest($ids, self::RECENT) as $delivery) {
            if ($delivery->kind === CrmDelivery::PUSH && !$delivery->isTest) {
                $recent[$delivery->connectionId][] = $delivery;
            }
        }

        $cards = [];
        foreach ($byAccount as $accountId => $connections) {
            $cards[$accountId] = $this->card($connections, $schemas, $names, $recent);
        }

        return $cards;
    }

    /**
     * @param list<CrmConnection> $connections
     * @param array<string, CrmAdapter> $schemas
     * @param array<string, string> $names
     * @param array<string, list<CrmDelivery>> $recent
     * @return array<string, mixed>
     */
    private function card(array $connections, array $schemas, array $names, array $recent): array
    {
        $running = array_values(array_filter($connections, static fn (CrmConnection $connection): bool => $connection->isActive() && !$connection->isHeld()));
        $shown = $running[0] ?? $connections[0];
        $alerted = null;
        foreach ($running as $connection) {
            $alerted ??= $connection->isAlerted() ? $connection : null;
        }
        $latest = null;
        foreach ($connections as $connection) {
            foreach ($recent[$connection->getId()] ?? [] as $push) {
                $latest = $latest === null || $push->createdAt > $latest->createdAt ? $push : $latest;
            }
        }
        $failed = null;
        foreach ($recent[($alerted ?? $shown)->getId()] ?? [] as $push) {
            $failed ??= $push->status !== CrmDelivery::SENT ? $push : null;
        }
        $state = $running === [] ? 'paused' : ($alerted !== null ? 'failing' : 'connected');

        return [
            'adapter' => $names[$shown->getAdapterId()] ?? 'CRM',
            'endpoint' => $this->endpoint($shown, $schemas[$shown->getAdapterId()] ?? null),
            'state' => $state,
            'lastError' => $state === 'failing' ? ($failed === null ? 'The CRM refused the last leads' : $this->error($failed)) : null,
            'checkedAt' => $this->millis->of($latest?->createdAt ?? $shown->getUpdatedAt()),
        ];
    }

    private function error(CrmDelivery $delivery): string
    {
        $text = $delivery->error !== '' ? $delivery->error : trim($delivery->responseBody);
        if ($text === '') {
            $text = $delivery->responseCode === null ? 'No answer from the CRM' : 'The CRM answered ' . $delivery->responseCode;
        }

        return mb_substr($text, 0, 200);
    }

    private function endpoint(CrmConnection $connection, ?CrmAdapter $adapter): string
    {
        $secret = [];
        foreach ($adapter?->getFields() ?? [] as $field) {
            if ($field['secret']) {
                $secret[$field['key']] = true;
            }
        }
        foreach ($connection->getValues() as $key => $value) {
            if ($value !== '' && !isset($secret[$key]) && in_array(strtolower((string) $key), self::ADDRESS_FIELDS, true)) {
                return mb_substr($value, 0, 200);
            }
        }

        return '';
    }
}
