<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<CrmConnection>
 */
class CrmConnectionRepository extends Repository
{
    /**
     * @return Collection<int, CrmConnection>
     */
    public function findForAccount(string $accountId): Collection
    {
        return $this->ordered(['accountId' => $accountId]);
    }

    /**
     * @return Collection<int, CrmConnection>
     */
    public function findForAdapter(string $adapterId): Collection
    {
        return $this->collection(['adapterId' => $adapterId]);
    }

    /**
     * @return Collection<int, CrmConnection>
     */
    public function findActive(): Collection
    {
        return $this->collection(['active' => true]);
    }

    public function findById(string $id): ?CrmConnection
    {
        $found = $this->findByPK($id);

        return $found instanceof CrmConnection ? $found : null;
    }
}
