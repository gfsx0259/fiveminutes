<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<CrmAdapter>
 */
class CrmAdapterRepository extends Repository
{
    /**
     * @return Collection<int, CrmAdapter>
     */
    public function findForOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId]);
    }

    public function findById(string $id): ?CrmAdapter
    {
        $found = $this->findByPK($id);

        return $found instanceof CrmAdapter ? $found : null;
    }

    public function findBySlug(string $organizationId, string $slug): ?CrmAdapter
    {
        $found = $this->findOne(['organizationId' => $organizationId, 'slug' => $slug]);

        return $found instanceof CrmAdapter ? $found : null;
    }
}
