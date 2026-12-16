<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<FundsRequest>
 */
class FundsRequestRepository extends Repository
{
    /**
     * @return list<FundsRequest>
     */
    public function latestOfAccount(string $accountId, int $limit = 200): array
    {
        /** @var list<FundsRequest> $requests */
        $requests = array_values($this->ordered(['accountId' => $accountId], $limit)->toArray());

        return $requests;
    }

    /**
     * @return list<FundsRequest>
     */
    public function latestOfOrganization(string $organizationId, int $limit = 1000): array
    {
        /** @var list<FundsRequest> $requests */
        $requests = array_values($this->ordered(['organizationId' => $organizationId], $limit)->toArray());

        return $requests;
    }

    /**
     * @return list<FundsRequest>
     */
    public function pendingOfOrganization(string $organizationId): array
    {
        /** @var list<FundsRequest> $requests */
        $requests = array_values($this->collection([
            'organizationId' => $organizationId,
            'status' => FundsStatus::Pending->value,
        ])->toArray());

        return $requests;
    }

    /**
     * @return Collection<int, FundsRequest>
     */
    public function findWithoutWallet(): Collection
    {
        return $this->collection(['walletId' => null]);
    }

    public function depositReferenceTaken(string $organizationId, string $reference): bool
    {
        return $this->select()
            ->where([
                'organizationId' => $organizationId,
                'kind' => FundsKind::Deposit->value,
                'reference' => $reference,
            ])
            ->where('status', 'in', [FundsStatus::Pending->value, FundsStatus::Completed->value])
            ->count() > 0;
    }
}
