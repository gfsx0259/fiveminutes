<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Clock;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: NoticeRepository::class, table: 'notifications')]
class Notice
{
    #[Column(type: 'datetime', name: 'read_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $readAt = null;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        #[Column(type: 'string')]
        private readonly string $kind,
        #[Column(type: 'string')]
        private readonly string $title,
        #[Column(type: 'string')]
        private readonly string $body,
        #[Column(type: 'string')]
        private readonly string $path,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?DateTimeInterface
    {
        return $this->readAt;
    }

    public function read(Clock $clock): void
    {
        $this->readAt ??= $clock->now();
    }
}
