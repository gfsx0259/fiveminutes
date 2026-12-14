<?php

declare(strict_types=1);

namespace App\Context\Lead;

use Cycle\Database\DatabaseProviderInterface;

final readonly class LeadFingerprints
{
    public const int DAYS = 30;

    public function __construct(private DatabaseProviderInterface $db) {}

    /**
     * @param callable(): void $action
     */
    public function admit(Lead $lead, callable $action): void
    {
        $this->db->database()->transaction(function () use ($lead, $action): void {
            $taken = array_diff_key($this->contacts($lead), $this->claim($lead));
            if ($taken !== []) {
                throw new LeadRejectedException(array_map(
                    static fn (string $name): string => sprintf('A lead with this %s already came in within the last %d days', $name, self::DAYS),
                    array_intersect_key(['phone' => 'phone', 'email' => 'e-mail'], $taken),
                ));
            }
            $action();
        });
    }

    /**
     * @return array<string, string> fingerprints that now belong to the lead, by field
     */
    public function claim(Lead $lead): array
    {
        $contacts = $this->contacts($lead);
        if ($contacts === []) {
            return [];
        }
        $sorted = $contacts;
        sort($sorted);
        $values = [];
        foreach ($sorted as $fingerprint) {
            array_push($values, $lead->getOrganizationId(), $fingerprint, $lead->getUuid(), $lead->getBuyerId(), $lead->getCreatedAt());
        }
        $rows = $this->db->database()->query(
            'INSERT INTO lead_fingerprints (organization_id, fingerprint, lead_uuid, buyer_id, created_at)
             VALUES ' . implode(', ', array_fill(0, count($sorted), '(?, ?, ?, ?, ?)')) . '
             ON CONFLICT (organization_id, fingerprint) DO UPDATE
             SET lead_uuid = EXCLUDED.lead_uuid, buyer_id = EXCLUDED.buyer_id, created_at = EXCLUDED.created_at
             WHERE lead_fingerprints.lead_uuid = EXCLUDED.lead_uuid
                OR lead_fingerprints.created_at < EXCLUDED.created_at - make_interval(days => ' . self::DAYS . ')
             RETURNING fingerprint',
            $values,
        )->fetchAll();
        $mine = array_map(static fn (array $row): string => trim((string) $row['fingerprint']), $rows);

        return array_intersect($contacts, $mine);
    }

    /**
     * @return array<string, string>
     */
    private function contacts(Lead $lead): array
    {
        $contacts = [];
        $phone = (string) preg_replace('/\D+/', '', $lead->getPhone());
        if ($phone !== '') {
            $contacts['phone'] = hash('sha256', 'phone:' . $phone);
        }
        $email = strtolower(trim($lead->getEmail()));
        if ($email !== '') {
            $contacts['email'] = hash('sha256', 'email:' . $email);
        }

        return $contacts;
    }
}
