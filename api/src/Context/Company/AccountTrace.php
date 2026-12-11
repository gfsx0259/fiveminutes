<?php

declare(strict_types=1);

namespace App\Context\Company;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: AccountTraceRepository::class, table: 'account_traces')]
class AccountTrace
{
    public const string IP = 'ip';
    public const string TELEGRAM = 'telegram';

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        #[Column(type: 'string')]
        private readonly string $kind,
        #[Column(type: 'string')]
        private readonly string $trace,
        #[Column(type: 'datetime', name: 'first_seen_at', typecast: 'datetime')]
        private readonly DateTimeInterface $firstSeenAt,
        #[Column(type: 'datetime', name: 'last_seen_at', typecast: 'datetime')]
        private DateTimeInterface $lastSeenAt,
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

    public function getTrace(): string
    {
        return $this->trace;
    }

    public function getLastSeenAt(): DateTimeInterface
    {
        return $this->lastSeenAt;
    }

    public function seenOn(DateTimeInterface $at): bool
    {
        return $this->lastSeenAt->format('Y-m-d') === $at->format('Y-m-d');
    }

    public function touch(DateTimeInterface $at): void
    {
        $this->lastSeenAt = $at;
    }
}
