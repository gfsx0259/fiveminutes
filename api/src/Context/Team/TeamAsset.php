<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Clock;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: TeamAssetRepository::class, table: 'team_assets')]
class TeamAsset
{
    public function __construct(
        #[Column(type: 'uuid', name: 'asset_id', primary: true)]
        private readonly string $assetId,
        #[Column(type: 'string', name: 'kind')]
        private readonly string $kind,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        #[Column(type: 'uuid', name: 'unit_id', nullable: true)]
        private ?string $unitId,
        #[Column(type: 'string', name: 'opened_by')]
        private readonly string $openedBy,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
    ) {}

    public function getAssetId(): string
    {
        return $this->assetId;
    }

    public function getKind(): AssetKind
    {
        return AssetKind::from($this->kind);
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getUnitId(): ?string
    {
        return $this->unitId;
    }

    public function getOpenedBy(): string
    {
        return $this->openedBy;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function moveTo(?string $unitId, Clock $clock): void
    {
        $this->unitId = $unitId;
        $this->updatedAt = $clock->now();
    }
}
