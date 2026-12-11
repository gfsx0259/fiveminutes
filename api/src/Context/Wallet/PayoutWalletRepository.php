<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<PayoutWallet>
 */
class PayoutWalletRepository extends Repository
{
    public function findById(string $id): ?PayoutWallet
    {
        $found = $this->findByPK($id);

        return $found instanceof PayoutWallet ? $found : null;
    }

    public function findOfAccount(string $accountId, WalletDirection $direction, string $address): ?PayoutWallet
    {
        $found = $this->findOne(['accountId' => $accountId, 'direction' => $direction->value, 'address' => $address]);

        return $found instanceof PayoutWallet ? $found : null;
    }

    /**
     * @return Collection<int, PayoutWallet>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    /**
     * @param list<string> $ids
     * @return Collection<int, PayoutWallet>
     */
    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new ArrayCollection();
        }
        /** @var list<PayoutWallet> $wallets */
        $wallets = array_values($this->select()->where('id', 'in', array_values(array_unique($ids)))->fetchAll());

        return new ArrayCollection($wallets);
    }
}
