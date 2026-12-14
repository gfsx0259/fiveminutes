<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use Cycle\Database\DatabaseProviderInterface;

final readonly class LeadPayouts
{
    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @return array<string, int> cents by lead uuid
     */
    public function ofOrganization(string $organizationId, ?string $buyerId = null): array
    {
        return $this->read(
            'organization_id = ?' . ($buyerId === null ? '' : ' AND user_id = ?'),
            $buyerId === null ? [$organizationId] : [$organizationId, $buyerId],
        );
    }

    /**
     * @param list<string> $leadUuids
     * @return array<string, int> cents by lead uuid
     */
    public function ofLeads(array $leadUuids): array
    {
        if ($leadUuids === []) {
            return [];
        }

        return $this->read('lead_uuid IN (' . implode(', ', array_fill(0, count($leadUuids), '?')) . ')', array_values($leadUuids));
    }

    public function ofLead(string $leadUuid): ?int
    {
        return $this->read('lead_uuid = ?', [$leadUuid])[$leadUuid] ?? null;
    }

    /**
     * @param list<string> $parameters
     * @return array<string, int>
     */
    private function read(string $where, array $parameters): array
    {
        $rows = $this->db->database()->query(
            'SELECT lead_uuid::text AS lead_uuid, sum(amount_cents)::bigint AS cents
             FROM wallet_transactions
             WHERE ' . $where . ' AND kind = ? AND lead_uuid IS NOT NULL
             GROUP BY lead_uuid',
            [...$parameters, TransactionKind::BuyerLeadCredit->value],
        )->fetchAll();

        return array_map(intval(...), array_column($rows, 'cents', 'lead_uuid'));
    }
}
