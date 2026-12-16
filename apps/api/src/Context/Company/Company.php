<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\User\UserRole;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;

#[Entity(repository: CompanyRepository::class, table: 'companies')]
class Company
{
    #[Column(type: 'string')]
    private readonly string $role;

    #[Column(type: 'string')]
    private string $name;

    #[Column(type: 'string')]
    private string $telegram = '';

    #[Column(type: 'uuid', name: 'account_id', nullable: true)]
    private ?string $accountId = null;

    #[Column(type: 'uuid', name: 'invite_id', nullable: true)]
    private ?string $inviteId = null;

    #[Column(type: 'uuid', name: 'manager_id', nullable: true)]
    private ?string $managerId = null;

    #[Column(type: 'string', name: 'invited_by')]
    private string $invitedBy = '';

    #[Column(type: 'decimal(5,2)', name: 'markup_percent', nullable: true, typecast: 'float')]
    private ?float $markupPercent = null;

    /** Partner-only. Null means no personal discount. */
    #[Column(type: 'decimal(5,2)', name: 'discount_percent', nullable: true, typecast: 'float')]
    private ?float $discountPercent = null;

    /** @var list<string> */
    #[Column(type: 'jsonb', typecast: 'json')]
    private array $geos = [];

    /** @var list<string> */
    #[Column(type: 'jsonb', typecast: 'json')]
    private array $verticals = [];

    #[Column(type: 'text')]
    private string $note = '';

    #[Column(type: 'datetime', name: 'stage_since', typecast: 'datetime')]
    private DateTimeInterface $stageSince;

    #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
    private DateTimeInterface $updatedAt;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        UserRole $role,
        string $name,
        #[Column(type: 'string')]
        private string $email,
        #[Column(type: 'string')]
        private string $stage,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {
        if ($role === UserRole::Admin) {
            throw new InvalidArgumentException('A company is a partner or a buyer');
        }
        $this->role = $role->value;
        $this->name = $this->requireName($name);
        $this->stageSince = $createdAt;
        $this->updatedAt = $createdAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getRole(): UserRole
    {
        return UserRole::from($this->role);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getTelegram(): string
    {
        return $this->telegram;
    }

    public function getAccountId(): ?string
    {
        return $this->accountId;
    }

    public function getInviteId(): ?string
    {
        return $this->inviteId;
    }

    public function getManagerId(): ?string
    {
        return $this->managerId;
    }

    public function getInvitedBy(): string
    {
        return $this->invitedBy;
    }

    public function getStage(): string
    {
        return $this->stage;
    }

    public function getStageSince(): DateTimeInterface
    {
        return $this->stageSince;
    }

    public function getMarkupPercent(): ?float
    {
        return $this->markupPercent;
    }

    public function getDiscountPercent(): ?float
    {
        return $this->discountPercent;
    }

    /**
     * @return list<string>
     */
    public function getGeos(): array
    {
        return $this->geos;
    }

    /**
     * @return list<string>
     */
    public function getVerticals(): array
    {
        return $this->verticals;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function rename(string $name, Clock $clock): void
    {
        $this->name = $this->requireName($name);
        $this->updatedAt = $clock->now();
    }

    public function reach(string $telegram, Clock $clock): void
    {
        $this->telegram = mb_substr(trim($telegram), 0, 64);
        $this->updatedAt = $clock->now();
    }

    public function assign(?string $managerId, Clock $clock): void
    {
        $this->managerId = $managerId;
        $this->updatedAt = $clock->now();
    }

    public function invite(string $inviteId, string $invitedBy, Clock $clock): void
    {
        $this->inviteId = $inviteId;
        $this->invitedBy = $invitedBy;
        $this->updatedAt = $clock->now();
    }

    public function link(string $accountId, Clock $clock): void
    {
        $this->accountId = $accountId;
        $this->updatedAt = $clock->now();
    }

    public function move(string $stage, Clock $clock): void
    {
        $this->stage = $stage;
        $this->stageSince = $clock->now();
        $this->updatedAt = $clock->now();
    }

    public function charge(?float $markupPercent, Clock $clock): void
    {
        if ($markupPercent !== null && ($markupPercent < 0 || $markupPercent > 100)) {
            throw new InvalidArgumentException('The fee must be between 0 and 100 percent');
        }
        $this->markupPercent = $markupPercent === null ? null : round($markupPercent, 2);
        $this->updatedAt = $clock->now();
    }

    public function discount(?float $discountPercent, Clock $clock): void
    {
        if ($discountPercent !== null && ($discountPercent < 0 || $discountPercent > 100)) {
            throw new InvalidArgumentException('The discount must be between 0 and 100 percent');
        }
        $this->discountPercent = $discountPercent === null ? null : round($discountPercent, 2);
        $this->updatedAt = $clock->now();
    }

    /**
     * @param list<string> $geos
     * @param list<string> $verticals
     */
    public function accept(array $geos, array $verticals, Clock $clock): void
    {
        $this->geos = $geos;
        $this->verticals = $verticals;
        $this->updatedAt = $clock->now();
    }

    public function annotate(string $note, Clock $clock): void
    {
        $this->note = trim($note);
        $this->updatedAt = $clock->now();
    }

    private function requireName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Company name is required');
        }

        return mb_substr($name, 0, 255);
    }
}
