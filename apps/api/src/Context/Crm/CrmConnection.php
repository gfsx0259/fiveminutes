<?php

declare(strict_types=1);

namespace App\Context\Crm;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

/**
 * A partner's CRM: an adapter plus the values of its fields. Secret values are stored sealed by `CrmVault`.
 */
#[Entity(repository: CrmConnectionRepository::class, table: 'crm_connections')]
class CrmConnection
{
    public const string SCOPE_ALL = 'all';
    public const string SCOPE_CPL = 'cpl';
    public const string SCOPE_CPA = 'cpa';

    public const array SCOPES = [self::SCOPE_ALL, self::SCOPE_CPL, self::SCOPE_CPA];

    #[Column(type: 'boolean', typecast: 'bool')]
    private bool $held = false;

    #[Column(type: 'datetime', name: 'alerted_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $alertedAt = null;

    /**
     * @param array<string, string> $values Field key => value; secret fields hold the sealed value
     */
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        #[Column(type: 'uuid', name: 'adapter_id')]
        private readonly string $adapterId,
        #[Column(type: 'string')]
        private string $name,
        #[Column(type: 'string')]
        private string $scope,
        #[Column(type: 'jsonb', typecast: 'json')]
        private array $values,
        #[Column(type: 'boolean', typecast: 'bool')]
        private bool $active,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
    ) {}

    /**
     * @param array<string, string> $values
     */
    public function revise(string $name, string $scope, array $values, bool $active, DateTimeInterface $at): void
    {
        $this->name = $name;
        $this->scope = $scope;
        $this->values = $values;
        $this->active = $active;
        $this->updatedAt = $at;
    }

    public function switch(bool $active, DateTimeInterface $at): void
    {
        $this->active = $active;
        $this->updatedAt = $at;
    }

    public function hold(bool $held, DateTimeInterface $at): void
    {
        $this->held = $held;
        $this->updatedAt = $at;
    }

    public function isHeld(): bool
    {
        return $this->held;
    }

    public function isAlerted(): bool
    {
        return $this->alertedAt !== null;
    }

    public function alert(?DateTimeInterface $at): void
    {
        $this->alertedAt = $at;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getAdapterId(): string
    {
        return $this->adapterId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    /**
     * @return array<string, string>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeInterface
    {
        return $this->updatedAt;
    }
}
