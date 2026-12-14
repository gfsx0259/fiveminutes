<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Infrastructure\Outage;
use DateTimeZone;
use Psr\Log\LoggerInterface;
use Throwable;

final readonly class LiveDayInjectRunner
{
    public function __construct(
        private LiveDayInjectStore $store,
        private LeadRepository $leads,
        private SaleBook $sales,
        private Outage $outage,
        private LoggerInterface $logger,
        private Clock $clock,
    ) {}

    public function publishDue(int $limit = 20): int
    {
        $published = 0;
        for ($turn = 0; $turn < $limit; ++$turn) {
            $row = $this->store->claimDue(1)[0] ?? null;
            if ($row === null) {
                break;
            }
            if ($this->publishClaimed($row['id'], $row['order_id'], $row['lead_uuid'])) {
                $published++;
            }
        }

        return $published;
    }

    private function publishClaimed(int $itemId, string $orderId, string $leadUuid): bool
    {
        try {
            return $this->publishOne($itemId, $orderId, $leadUuid);
        } catch (Throwable $exception) {
            if ($this->outage->caused($exception)) {
                $this->store->reschedule($itemId);

                throw $exception;
            }
            $this->logger->error('Held lead was not sold', ['leadUuid' => $leadUuid, 'orderId' => $orderId, 'error' => $exception->getMessage()]);
            $this->store->markFailed($itemId);

            return false;
        }
    }

    private function publishOne(int $itemId, string $orderId, string $leadUuid): bool
    {
        $lead = $this->leads->findByUuid($leadUuid);
        if ($lead === null || $lead->getStatus() !== LeadStatus::InStock) {
            $this->store->markFailed($itemId);

            return false;
        }

        $at = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        $deal = $this->sales->sell($lead, $orderId, $at);
        if (!$deal->isSold()) {
            $this->store->markSkipped($itemId);
        }
        $this->sales->conclude($deal, $at);

        return $deal->isSold();
    }
}
