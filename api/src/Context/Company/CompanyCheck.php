<?php

declare(strict_types=1);

namespace App\Context\Company;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: CompanyCheckRepository::class, table: 'company_checks')]
class CompanyCheck
{
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'string', name: 'pair_key')]
        private string $pairKey,
        #[Column(type: 'string')]
        private readonly string $note,
        #[Column(type: 'string', name: 'checked_by')]
        private readonly string $checkedBy,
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

    public function getPairKey(): string
    {
        return $this->pairKey;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getCheckedBy(): string
    {
        return $this->checkedBy;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function replaceId(string $from, string $to): void
    {
        $ids = array_map(static fn (string $id): string => $id === $from ? $to : $id, explode(':', $this->pairKey));
        sort($ids);
        $this->pairKey = implode(':', $ids);
    }

    public function involves(string $id): bool
    {
        return in_array($id, explode(':', $this->pairKey), true);
    }
}
