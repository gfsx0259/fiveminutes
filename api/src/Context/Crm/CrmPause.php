<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\Company;
use App\Context\Company\CompanyMissingException;
use App\Context\Company\CompanyRepository;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class CrmPause
{
    private const int RELEASE_LIMIT = 1000;

    public function __construct(
        private AdminGate $gate,
        private CompanyRepository $companies,
        private CrmConnectionRepository $connections,
        private CrmDeliveryRepository $deliveries,
        private CrmJobQueue $queue,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function switch(User $admin, string $companyId, bool $paused): void
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
        $company = $this->companies->findInOrganization($admin->getOrganizationId(), $companyId);
        if (!$company instanceof Company) {
            throw new CompanyMissingException();
        }
        $accountId = $company->getAccountId();
        $connections = $accountId === null ? [] : $this->connections->findForAccount($accountId)->toArray();
        if ($connections === []) {
            throw new DomainException('This company has no CRM connection');
        }
        $changed = array_filter($connections, static fn (CrmConnection $connection): bool => $connection->isHeld() !== $paused);
        foreach ($changed as $connection) {
            $connection->hold($paused, $this->clock->now());
            $this->entityManager->persist($connection);
        }
        $released = [];
        if (!$paused) {
            foreach ($connections as $connection) {
                foreach ($this->deliveries->heldLeads($connection->getId(), self::RELEASE_LIMIT) as $leadUuid) {
                    $released[] = new CrmJob($this->uuids->uuid4()->toString(), $connection->getId(), $leadUuid, 0.0);
                }
            }
        }
        if ($changed !== [] || $released !== []) {
            $this->journal->record(
                $admin,
                EventCategory::Integrations,
                ($paused ? 'Paused the CRM of ' : 'Resumed the CRM of ') . $company->getName() . ($released === [] ? '' : ', ' . count($released) . ' held lead' . (count($released) === 1 ? '' : 's') . ' queued for sending'),
                new EventTarget('account', $accountId ?? $company->getId(), $company->getName()),
            );
        }
        $this->entityManager->run();
        foreach ($released as $job) {
            $this->queue->publish(CrmStage::First, $job);
        }
    }
}
