<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\User\UserRole;
use App\Value\Email;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class CompanyFactory
{
    public function __construct(
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function create(string $organizationId, UserRole $role, string $name, string $email, string $stage): Company
    {
        return new Company(
            $this->uuids->uuid4()->toString(),
            $organizationId,
            $role,
            $name,
            (new Email($email))->toString(),
            $stage,
            $this->clock->now(),
        );
    }
}
