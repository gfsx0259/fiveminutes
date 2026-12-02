<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Infrastructure\Orm\Repository;

/**
 * @extends Repository<TeamAsset>
 */
class TeamAssetRepository extends Repository
{
    /**
     * @return array<string, TeamAsset>
     */
    public function byAssetOf(string $accountId, AssetKind $kind): array
    {
        $assets = [];
        foreach ($this->select()->where(['accountId' => $accountId, 'kind' => $kind->value])->fetchAll() as $asset) {
            if ($asset instanceof TeamAsset) {
                $assets[$asset->getAssetId()] = $asset;
            }
        }

        return $assets;
    }

    /**
     * @param list<string> $unitIds
     * @return list<string>
     */
    public function idsIn(string $accountId, AssetKind $kind, array $unitIds): array
    {
        if ($unitIds === []) {
            return [];
        }

        $ids = [];
        $select = $this->select()->where(['accountId' => $accountId, 'kind' => $kind->value])->where('unitId', 'in', $unitIds);
        foreach ($select->fetchAll() as $asset) {
            if ($asset instanceof TeamAsset) {
                $ids[] = $asset->getAssetId();
            }
        }

        return $ids;
    }

    /**
     * @return list<TeamAsset>
     */
    public function findInUnit(string $unitId): array
    {
        /** @var list<TeamAsset> $assets */
        $assets = array_values($this->select()->where(['unitId' => $unitId])->fetchAll());

        return $assets;
    }
}
