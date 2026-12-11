<?php

declare(strict_types=1);

namespace App\Context\Queue;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use DomainException;

#[Entity(repository: FailedMessageRepository::class, table: 'failed_messages')]
class FailedMessage
{
    #[Column(type: 'datetime', name: 'resolved_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $resolvedAt = null;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'string')]
        private readonly string $worker,
        #[Column(type: 'string')]
        private readonly string $topic,
        #[Column(type: 'string', name: 'consumer_group')]
        private readonly string $group,
        #[Column(type: 'string', name: 'message_key')]
        private readonly string $key,
        #[Column(type: 'text')]
        private readonly string $payload,
        #[Column(type: 'string')]
        private readonly string $error,
        #[Column(type: 'smallInteger', typecast: 'int')]
        private readonly int $attempts,
        #[Column(type: 'uuid', name: 'organization_id', nullable: true)]
        private readonly ?string $organizationId,
        #[Column(type: 'uuid', name: 'lead_uuid', nullable: true)]
        private readonly ?string $leadUuid,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getWorker(): string
    {
        return $this->worker;
    }

    public function getTopic(): string
    {
        return $this->topic;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getPayload(): string
    {
        return $this->payload;
    }

    public function getError(): string
    {
        return $this->error;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function getOrganizationId(): ?string
    {
        return $this->organizationId;
    }

    public function getLeadUuid(): ?string
    {
        return $this->leadUuid;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?DateTimeInterface
    {
        return $this->resolvedAt;
    }

    public function resolve(DateTimeInterface $at): void
    {
        if ($this->resolvedAt !== null) {
            throw new DomainException('This message was already sent again');
        }
        $this->resolvedAt = $at;
    }
}
