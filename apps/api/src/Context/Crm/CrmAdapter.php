<?php

declare(strict_types=1);

namespace App\Context\Crm;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

/**
 * A recipe for one CRM: what the partner fills in, how a lead is pushed, how a deposit is read back.
 * The recipe is checked by `CrmAdapterSchema` before it is stored.
 */
#[Entity(repository: CrmAdapterRepository::class, table: 'crm_adapters')]
class CrmAdapter
{
    /**
     * @param list<array{key: string, secret: bool, required: bool, default: ?string}> $fields
     * @param array<string, mixed> $pushSchema
     * @param array<string, mixed>|null $pullSchema
     */
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'string')]
        private string $slug,
        #[Column(type: 'string')]
        private string $name,
        #[Column(type: 'jsonb', typecast: 'json')]
        private array $fields,
        #[Column(type: 'jsonb', name: 'push_schema', typecast: 'json')]
        private array $pushSchema,
        #[Column(type: 'jsonb', name: 'pull_schema', nullable: true, typecast: 'json')]
        private ?array $pullSchema,
        #[Column(type: 'boolean', typecast: 'bool')]
        private bool $active,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
    ) {}

    /**
     * @param list<array{key: string, secret: bool, required: bool, default: ?string}> $fields
     * @param array<string, mixed> $pushSchema
     * @param array<string, mixed>|null $pullSchema
     */
    public function revise(string $slug, string $name, array $fields, array $pushSchema, ?array $pullSchema, bool $active, DateTimeInterface $at): void
    {
        $this->slug = $slug;
        $this->name = $name;
        $this->fields = $fields;
        $this->pushSchema = $pushSchema;
        $this->pullSchema = $pullSchema;
        $this->active = $active;
        $this->updatedAt = $at;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return list<array{key: string, secret: bool, required: bool, default: ?string}>
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPushSchema(): array
    {
        return $this->pushSchema;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPullSchema(): ?array
    {
        return $this->pullSchema;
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
