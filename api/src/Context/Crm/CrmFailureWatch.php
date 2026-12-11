<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\User\User;
use App\Context\User\UserRepository;
use Cycle\ORM\EntityManagerInterface;

final readonly class CrmFailureWatch
{
    public const int STREAK = 5;

    public function __construct(
        private CrmDeliveryRepository $deliveries,
        private CrmDuplicate $duplicates,
        private UserRepository $users,
        private CompanyRepository $companies,
        private AdminJournal $journal,
        private Notifier $notifier,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function after(CrmConnection $connection, CrmDelivery $delivery): void
    {
        if ($delivery->status === CrmDelivery::SENT && $connection->isAlerted()) {
            $connection->alert(null);
            $this->entityManager->persist($connection);
            $this->entityManager->run();

            return;
        }
        if ($delivery->status !== CrmDelivery::FAILED || $connection->isAlerted()) {
            return;
        }
        $last = $this->deliveries->finishedPushes($connection->getId(), self::STREAK * 4)
            ->filter(fn (CrmDelivery $push): bool => !$this->duplicates->in($push))
            ->map(static fn (CrmDelivery $push): string => $push->status)
            ->slice(0, self::STREAK);
        if (count($last) < self::STREAK || array_unique($last) !== [CrmDelivery::FAILED]) {
            return;
        }
        $this->raise($connection, $delivery);
    }

    private function raise(CrmConnection $connection, CrmDelivery $delivery): void
    {
        $account = $this->users->findByPK($connection->getAccountId());
        $company = $this->companies->findByAccount($connection->getAccountId());
        $connection->alert($this->clock->now());
        $this->entityManager->persist($connection);
        $this->journal->system(
            $connection->getOrganizationId(),
            EventCategory::Integrations,
            'CRM connection "' . $connection->getName() . '" failed ' . self::STREAK . ' pushes in a row: ' . ($delivery->error === '' ? 'no reason given' : $delivery->error),
            new EventTarget('account', $connection->getAccountId(), $company?->getName() ?? ''),
        );
        if ($account instanceof User) {
            $this->notifier->tell(
                $account,
                NoticeKind::DeliveryFailed,
                'Your CRM is not accepting leads',
                'The last ' . self::STREAK . ' leads sent to "' . $connection->getName() . '" were refused. Last error: ' . ($delivery->error === '' ? 'none' : $delivery->error) . '. Check the connection settings.',
                '/integration',
            );
        }
        $this->entityManager->run();
    }
}
