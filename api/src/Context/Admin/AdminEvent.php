<?php

declare(strict_types=1);

namespace App\Context\Admin;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: AdminEventRepository::class, table: 'admin_events')]
class AdminEvent
{
    /**
     * @param list<array{field: string, from: string, to: string}> $changes
     */
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'string')]
        private readonly string $actor,
        #[Column(type: 'string', name: 'actor_kind')]
        private readonly string $actorKind,
        #[Column(type: 'string', name: 'as_account', nullable: true)]
        private readonly ?string $asAccount,
        #[Column(type: 'string')]
        private readonly string $category,
        #[Column(type: 'string')]
        private readonly string $message,
        #[Column(type: 'string', name: 'target_kind', nullable: true)]
        private readonly ?string $targetKind,
        #[Column(type: 'string', name: 'target_id', nullable: true)]
        private readonly ?string $targetId,
        #[Column(type: 'string', name: 'target_label', nullable: true)]
        private readonly ?string $targetLabel,
        #[Column(type: 'jsonb', typecast: 'json')]
        private readonly array $changes,
        #[Column(type: 'string', nullable: true)]
        private readonly ?string $ip,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getActor(): string
    {
        return $this->actor;
    }

    public function getActorKind(): string
    {
        return $this->actorKind;
    }

    public function getAsAccount(): ?string
    {
        return $this->asAccount;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getTarget(): ?EventTarget
    {
        return $this->targetKind === null
            ? null
            : new EventTarget($this->targetKind, (string) $this->targetId, (string) $this->targetLabel);
    }

    /**
     * @return list<array{field: string, from: string, to: string}>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }
}
