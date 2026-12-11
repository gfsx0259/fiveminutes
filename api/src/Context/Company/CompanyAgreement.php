<?php

declare(strict_types=1);

namespace App\Context\Company;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;

#[Entity(repository: CompanyAgreementRepository::class, table: 'company_agreements')]
class CompanyAgreement
{
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'company_id')]
        private readonly string $companyId,
        #[Column(type: 'text')]
        private readonly string $body,
        #[Column(type: 'string', name: 'created_by')]
        private readonly string $createdBy,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getCompanyId(): string
    {
        return $this->companyId;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getCreatedBy(): string
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }
}
