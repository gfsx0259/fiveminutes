<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Context\Market\OrderRepository;
use App\Context\Market\Permit;
use App\Context\Market\PresetMatch;
use App\Context\Tree\OrderPool;
use App\Context\Tree\Tree;
use Cycle\ORM\EntityManagerInterface;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use PDOException;
use Throwable;

final readonly class Sale
{
    private const int MAX_OFFERS = 200;

    public function __construct(
        private Tree $tree,
        private PresetMatch $presets,
        private OrderRepository $orders,
        private OrderPool $pool,
        private Permit $permits,
        private PlacementRepository $placements,
        private LeadRepository $leads,
        private SaleBook $sales,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function place(Lead $lead): Lead
    {
        if ($lead->isTest()) {
            // A test lead proves the delivery chain: it is kept for its buyer, never sold, shelved or settled.
            $this->leads->add($lead);

            return $lead;
        }

        $this->entityManager->clean(true);
        $existing = $this->placements->findByLead($lead->getUuid());
        if ($existing !== null) {
            return $this->replay($lead, $existing);
        }

        $at = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        try {
            return $this->offer($lead, $at) ?? $this->shelve($lead, $at);
        } catch (Throwable $exception) {
            if (!$this->duplicate($exception)) {
                throw $exception;
            }
            $this->entityManager->clean(true);
            $existing = $this->placements->findByLead($lead->getUuid());
            if ($existing === null) {
                throw $exception;
            }

            return $this->replay($lead, $existing);
        }
    }

    private function offer(Lead $lead, DateTimeImmutable $at): ?Lead
    {
        for ($turn = 0; $turn < self::MAX_OFFERS; ++$turn) {
            $pick = $this->tree->take($lead, $at);
            if ($pick === null) {
                return null;
            }
            try {
                $deal = $this->sales->sell($lead, $pick->orderId, $at, $pick);
            } catch (Throwable $exception) {
                $this->pool->release($lead->getOrganizationId(), $pick->orderId, $pick->localDay);

                throw $exception;
            }
            if (!$deal->isSold()) {
                $this->pool->release($lead->getOrganizationId(), $pick->orderId, $pick->localDay);
            }
            $this->sales->conclude($deal, $at);
            if ($deal->isSold()) {
                return $deal->lead;
            }
            if ($deal->outcome === DealOutcome::LeadTaken) {
                $placement = $this->placements->findByLead($lead->getUuid());

                return $placement === null ? null : $this->replay($lead, $placement);
            }
        }

        return null;
    }

    private function shelve(Lead $lead, DateTimeImmutable $at): Lead
    {
        $this->entityManager->clean(true);
        $stored = $lead->withPreset($this->presets->forLead($lead)?->getId())->hold($at);
        $this->entityManager->persist(new Placement($stored->getUuid(), null, null, 0, null, $at));
        $this->permits->consume($stored, null);
        $this->entityManager->run();
        $this->leads->add($stored);

        return $stored;
    }

    private function replay(Lead $lead, Placement $placement): Lead
    {
        $known = $this->leads->findByUuid($lead->getUuid());
        $order = $placement->getOrderId() === null ? null : $this->orders->findById($placement->getOrderId());
        if ($order === null) {
            if ($known !== null) {
                return $known;
            }
            $held = $lead->withPreset($this->presets->forLead($lead)?->getId())->hold($this->instant($placement->getCreatedAt()));
            $this->leads->add($held);

            return $held;
        }

        $sold = $known?->getSellerId() === null ? $this->sales->restore($known ?? $lead, $placement, $order) : $known;
        $this->sales->announce($sold, $order);

        return $sold;
    }

    private function instant(DateTimeInterface $at): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'));
    }

    private function duplicate(Throwable $exception): bool
    {
        while ($exception !== null) {
            if ($exception instanceof PDOException && ($exception->errorInfo[0] ?? null) === '23505') {
                return true;
            }
            if (str_contains($exception->getMessage(), '23505')) {
                return true;
            }
            $exception = $exception->getPrevious();
        }

        return false;
    }
}
