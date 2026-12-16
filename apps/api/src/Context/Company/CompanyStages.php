<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use Cycle\ORM\EntityManagerInterface;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class CompanyStages
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function move(Company $company, string $stage, string $movedBy, string $note = ''): bool
    {
        if ($company->getStage() === $stage) {
            return false;
        }
        $company->move($stage, $this->clock);
        $this->trace($company, $movedBy, $note);

        return true;
    }

    public function trace(Company $company, string $movedBy, string $note = ''): void
    {
        $this->entityManager->persist($company);
        $this->entityManager->persist(new StageMove(
            $this->uuids->uuid4()->toString(),
            $company->getId(),
            $company->getStage(),
            $movedBy,
            mb_substr(trim($note), 0, 500),
            $this->clock->now(),
        ));
    }
}
