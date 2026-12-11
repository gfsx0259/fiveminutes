<?php

declare(strict_types=1);

namespace App\Context\Lead;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: LeadConversionNoteRepository::class, table: 'lead_conversion_notes')]
class LeadConversionNote
{
    public const string REOPENED = 'reopened';

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'lead_uuid')]
        private readonly string $leadUuid,
        #[Column(type: 'string')]
        private readonly string $outcome,
        #[Column(type: 'text')]
        private readonly string $reason,
        #[Column(type: 'uuid', name: 'actor_id')]
        private readonly string $actorId,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getLeadUuid(): string
    {
        return $this->leadUuid;
    }

    public function getOutcome(): string
    {
        return $this->outcome;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }
}
