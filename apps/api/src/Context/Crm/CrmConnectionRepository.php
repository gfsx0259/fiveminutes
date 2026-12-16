<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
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
        return $this->collection(['active' => true, 'held' => false]);
    }

    /**
     * @param list<string> $ids
     * @return Collection<int, CrmConnection>
     */
    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new ArrayCollection();
        }
        /** @var list<CrmConnection> $connections */
        $connections = array_values($this->select()->where('id', 'in', array_values(array_unique($ids)))->fetchAll());

        return new ArrayCollection($connections);
    }

    public function findById(string $id): ?CrmConnection
    {
        $found = $this->findByPK($id);

        return $found instanceof CrmConnection ? $found : null;
    }

    /**
     * @return Collection<int, CrmConnection>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId]);
    }
}
