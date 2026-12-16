<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Clock;
use App\Context\Admin\AdminRole;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: InviteRepository::class, table: 'invites')]
class Invite
{
    #[Column(type: 'string')]
    private readonly string $role;

    #[Column(type: 'boolean', typecast: 'bool')]
    private bool $active;

    /** @var list<string>|null */
    #[Column(type: 'jsonb', name: 'admin_roles', nullable: true, typecast: 'json')]
    private ?array $adminRoles;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'string')]
        private readonly string $email,
        UserRole $role,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
        #[Column(type: 'string')]
        private string $name = '',
        ?array $adminRoles = null,
    ) {
        $this->role = $role->value;
        $this->active = true;
        $this->adminRoles = $adminRoles;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): UserRole
    {
        return UserRole::from($this->role);
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return list<AdminRole>|null null grants every role
     */
    public function adminRoles(): ?array
    {
        return $this->adminRoles === null
            ? null
            : array_values(array_filter(array_map(AdminRole::tryFrom(...), $this->adminRoles)));
    }

    /**
     * @param list<AdminRole> $roles
     */
    public function grant(string $name, array $roles, Clock $clock): void
    {
        $this->name = trim($name);
        $this->adminRoles = array_map(static fn (AdminRole $role): string => $role->value, $roles);
        $this->updatedAt = $clock->now();
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function accept(Clock $clock): void
    {
        $this->active = false;
        $this->updatedAt = $clock->now();
    }
}
