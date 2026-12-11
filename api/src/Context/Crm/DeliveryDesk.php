<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Lead\LeadRepository;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class DeliveryDesk
{
    public const int MAX_RESEND = 50;

    public function __construct(
        private AdminGate $gate,
        private DeliveryBook $book,
        private CrmDeliveryRepository $deliveries,
        private CrmConnectionRepository $connections,
        private LeadRepository $leads,
        private CrmCourier $courier,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
    ) {}

    /**
     * @param list<string> $ids lead uuids, the ids of the delivery rows
     * @return array{deliveries: list<array<string, mixed>>, skipped: int}
     */
    public function resend(User $admin, array $ids): array
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
        $ids = array_values(array_unique($ids));
        if ($ids === [] || count($ids) > self::MAX_RESEND) {
            throw new InvalidArgumentException('Pick from 1 to ' . self::MAX_RESEND . ' deliveries');
        }
        $organizationId = $admin->getOrganizationId();
        $byLead = [];
        foreach ($this->deliveries->pushesOfLeads($organizationId, $ids) as $try) {
            $byLead[(string) $try->leadUuid][] = $try;
        }
        $connections = [];
        foreach ($this->connections->findByIds(array_values(array_unique(array_map(static fn (array $tries): string => $tries[0]->connectionId, $byLead)))) as $connection) {
            $connections[$connection->getId()] = $connection;
        }
        $leads = [];
        foreach ($this->leads->findByUuids(array_keys($byLead)) as $lead) {
            $leads[$lead->getUuid()] = $lead;
        }

        $sent = [];
        foreach ($ids as $id) {
            $tries = $byLead[$id] ?? [];
            $connection = $tries === [] ? null : ($connections[$tries[0]->connectionId] ?? null);
            $lead = $leads[$id] ?? null;
            if (
                $connection === null
                || $lead === null
                || !$connection->isActive()
                || $connection->isHeld()
                || $lead->getSellerId() !== $connection->getAccountId()
                || array_filter($tries, static fn (CrmDelivery $try): bool => $try->status === CrmDelivery::SENT) !== []
            ) {
                continue;
            }
            $this->courier->deliver(new CrmJob($this->uuids->uuid4()->toString(), $connection->getId(), $id, 0.0), CrmStage::First);
            $sent[] = $id;
        }
        if ($sent !== []) {
            $this->journal->record(
                $admin,
                EventCategory::Integrations,
                'Resent ' . count($sent) . ' lead' . (count($sent) === 1 ? '' : 's') . ' to partner CRMs',
            );
            $this->entityManager->run();
        }

        return ['deliveries' => $this->book->of($organizationId, $sent), 'skipped' => count($ids) - count($sent)];
    }
}
