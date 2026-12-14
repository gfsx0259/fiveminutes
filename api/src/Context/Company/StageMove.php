<?php

declare(strict_types=1);

namespace App\Context\Company;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: StageMoveRepository::class, table: 'company_stage_moves')]
class StageMove
{
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'company_id')]
        private readonly string $companyId,
        #[Column(type: 'string')]
        private readonly string $stage,
        #[Column(type: 'string', name: 'moved_by')]
        private readonly string $movedBy,
        #[Column(type: 'string')]
        private readonly string $note,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getCompanyId(): string
    {
        return $this->companyId;
    }

    public function getStage(): string
    {
        return $this->stage;
    }

    public function getMovedBy(): string
    {
        return $this->movedBy;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }
}
