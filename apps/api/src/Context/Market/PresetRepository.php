<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Preset>
 */
class PresetRepository extends Repository
{
    /**
     * @return Collection<int, Preset>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId]);
    }

    /**
     * @return Collection<int, Preset>
     */
    public function findActiveByOrganization(string $organizationId): Collection
    {
        return $this->ordered(['organizationId' => $organizationId, 'archivedAt' => null]);
    }

    /**
     * @return Collection<int, Preset>
     */
    public function matching(
        string $organizationId,
        string $country,
        string $trafficSource,
        string $age,
        string $gender,
    ): Collection {
        return $this->ordered([
            'organizationId' => $organizationId,
            'country' => $country,
            'trafficSource' => $trafficSource,
            'age' => $age,
            'gender' => $gender,
        ]);
    }

    /**
     * @param list<string> $ids
     * @return Collection<int, Preset>
     */
    public function findByIds(string $organizationId, array $ids): Collection
    {
        if ($ids === []) {
            return new ArrayCollection([]);
        }

        /** @var list<Preset> $entities */
        $entities = array_values(
            $this->select()
                ->where(['organizationId' => $organizationId])
                ->where('id', 'in', $ids)
                ->fetchAll(),
        );

        return new ArrayCollection($entities);
    }

    public function findById(string $id): ?Preset
    {
        $found = $this->findByPK($id);

        return $found instanceof Preset ? $found : null;
    }
}
