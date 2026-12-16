<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Clock;
use App\Context\Company\AccountTrace;
use App\Context\Company\AccountTraceRepository;
use App\Context\Company\CompanyRepository;
use Cycle\ORM\EntityManagerInterface;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class AccountTraces
{
    public function __construct(
        private AccountTraceRepository $traces,
        private CompanyRepository $companies,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function seen(User $account, string $ip): void
    {
        if ($account->getRole() === UserRole::Admin || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return;
        }
        $this->remember($account, AccountTrace::IP, $ip);
        $telegram = $this->companies->findByAccount($account->getId())?->getTelegram() ?? '';
        if ($telegram !== '') {
            $this->remember($account, AccountTrace::TELEGRAM, mb_strtolower(ltrim($telegram, '@')));
        }
        $this->entityManager->run();
    }

    private function remember(User $account, string $kind, string $value): void
    {
        $now = $this->clock->now();
        $known = $this->traces->findTrace($account->getId(), $kind, $value);
        if ($known instanceof AccountTrace) {
            if (!$known->seenOn($now)) {
                $known->touch($now);
                $this->entityManager->persist($known);
            }

            return;
        }
        $this->entityManager->persist(new AccountTrace(
            $this->uuids->uuid4()->toString(),
            $account->getOrganizationId(),
            $account->getId(),
            $kind,
            $value,
            $now,
            $now,
        ));
    }
}
