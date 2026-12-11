<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\Report\StockShelf;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class StockBlockDesk
{
    public function __construct(
        private StockBlockLots $lots,
        private StockBlockRepository $blocks,
        private StockShelf $shelf,
        private OrganizationShelfAge $shelfAge,
        private CompanyRepository $companies,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function payload(User $admin): array
    {
        return array_values($this->lots->all($admin->getOrganizationId())->map(static fn (StockBlockLot $lot): array => $lot->payload())->toArray());
    }

    public function sell(User $admin, string $lotId, bool $onSale): void
    {
        $lot = $this->lot($admin, $lotId);
        $organizationId = $admin->getOrganizationId();
        $block = $this->blocks->findGroup($organizationId, $lot->buyerId, $lot->vertical, $lot->country, $lot->model);

        if ($onSale === ($block === null)) {
            return;
        }
        if ($onSale && $block instanceof StockBlock) {
            $this->entityManager->delete($block);
        } else {
            $this->entityManager->persist(new StockBlock(
                $this->uuids->uuid4()->toString(),
                $organizationId,
                $lot->buyerId,
                strtolower($lot->vertical),
                strtoupper($lot->country),
                strtolower($lot->model),
                $admin->getEmail(),
                $this->clock->now(),
            ));
        }

        $this->journal->record(
            $admin,
            EventCategory::Marketplace,
            ($onSale ? 'Put the lot back on sale: ' : 'Took the lot off sale: ') . $this->title($admin, $lot),
            new EventTarget('stock', $lot->id, $lot->label()),
            [['field' => 'On sale', 'from' => $onSale ? 'No' : 'Yes', 'to' => $onSale ? 'Yes' : 'No']],
        );
        $this->entityManager->run();
    }

    public function expire(User $admin, string $lotId, int $olderThanHours): int
    {
        $lot = $this->lot($admin, $lotId);
        $removed = $this->shelf->expire($admin->getOrganizationId(), $lot->buyerId, strtolower($lot->vertical), strtoupper($lot->country), $lot->segments, $olderThanHours, $this->shelfAge->forOrganization($admin->getOrganizationId())->horizonMinutes);

        $this->journal->record(
            $admin,
            EventCategory::Marketplace,
            sprintf('Removed %d unsold %s from the shelf: %s', $removed, $removed === 1 ? 'lead' : 'leads', $this->title($admin, $lot)),
            new EventTarget('stock', $lot->id, $lot->label()),
            [['field' => 'Older than', 'from' => '', 'to' => $olderThanHours . ' h']],
        );
        $this->entityManager->run();

        return $removed;
    }

    private function lot(User $admin, string $lotId): StockBlockLot
    {
        $lot = $this->lots->all($admin->getOrganizationId())->get($lotId);
        if (!$lot instanceof StockBlockLot) {
            throw new StockLotMissingException('Stock lot was not found');
        }

        return $lot;
    }

    private function title(User $admin, StockBlockLot $lot): string
    {
        $company = $this->companies->findInOrganization($admin->getOrganizationId(), $lot->buyerId);

        return $lot->label() . ' from ' . ($company?->getName() ?? 'an affiliate');
    }
}
