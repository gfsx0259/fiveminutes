<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Wallet\SettlementKind;
use App\Infrastructure\Orm\Repository;
use Cycle\Database\Injection\Fragment;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Placement>
 */
class PlacementRepository extends Repository
{
    private const int CHUNK = 1000;

    /**
     * @param list<string> $leadUuids
     * @return array<string, Placement>
     */
    public function forLeads(array $leadUuids): array
    {
        $found = [];
        foreach (array_chunk($leadUuids, self::CHUNK) as $uuids) {
            foreach ($this->select()->where('leadUuid', 'in', $uuids)->fetchAll() as $placement) {
                if ($placement instanceof Placement) {
                    $found[$placement->getLeadUuid()] = $placement;
                }
            }
        }

        return $found;
    }

    public function findByLead(string $leadUuid): ?Placement
    {
        $found = $this->findByPK($leadUuid);

        return $found instanceof Placement ? $found : null;
    }

    public function lockByLead(string $leadUuid): ?Placement
    {
        $found = $this->select()->wherePK($leadUuid)->forUpdate()->fetchOne();

        return $found instanceof Placement ? $found : null;
    }

    public function unchargedCents(string $sellerId): int
    {
        return (int) $this->select()
            ->where(['sellerId' => $sellerId, 'chargedAt' => null])
            ->where('soldAt', '!=', null)
            ->where(new Fragment(
                'NOT EXISTS (SELECT 1 FROM wallet_settlement_claims c WHERE c.lead_uuid = "placement"."lead_uuid" AND c.kind IN (?, ?))',
                SettlementKind::CplDelivered->value,
                SettlementKind::CpaPartnerCharge->value,
            ))
            ->sum('priceCents');
    }

    /**
     * @return Collection<int, Placement>
     */
    public function unannounced(DateTimeInterface $soldBefore, int $limit): Collection
    {
        /** @var list<Placement> $placements */
        $placements = array_values($this->select()
            ->where(['announcedAt' => null])
            ->where('soldAt', '<', $soldBefore)
            ->orderBy('soldAt')
            ->limit($limit)
            ->fetchAll());

        return new ArrayCollection($placements);
    }
}
