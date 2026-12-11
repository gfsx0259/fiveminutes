<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Clock;
use App\Context\Lead\Lead;
use App\Context\Lead\LeadEvent;
use App\Context\Lead\LeadEventQueue;
use App\Context\User\User;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Publishes what happened to a lead to the events topic. Who listens, and what they send, is decided by the consumers,
 * so the lead flow does no work for postbacks beyond one message. A failure is logged and dropped: it never breaks the lead flow.
 */
final readonly class PostbackDispatcher
{
    public function __construct(
        private LeadEventQueue $events,
        private PostbackPayloads $payloads,
        private Clock $clock,
        private LoggerInterface $logger,
    ) {}

    public function lead(PostbackEvent $event, Lead $lead): bool
    {
        $at = $this->clock->now();

        return $this->publish(new LeadEvent(
            $event->value,
            $lead->getOrganizationId(),
            array_values(array_filter([$lead->getBuyerId(), $lead->getSellerId()])),
            $lead->getUuid(),
            $lead->isTest(),
            $at,
            $this->payloads->forLead($event, $lead, $at)->values(),
        ));
    }

    /**
     * @param array<mixed, mixed> $body
     * @param array<string, string> $errors
     */
    public function rejected(User $buyer, array $body, array $errors): void
    {
        $isTest = in_array($body['is_test'] ?? false, [true, 1, '1', 'true'], true);
        $at = $this->clock->now();
        $this->publish(new LeadEvent(
            PostbackEvent::Rejected->value,
            $buyer->getOrganizationId(),
            [$buyer->getId()],
            null,
            $isTest,
            $at,
            $this->payloads->forRejection($body, $errors, $isTest, $at)->values(),
        ));
    }

    private function publish(LeadEvent $event): bool
    {
        try {
            $this->events->publish($event);

            return true;
        } catch (Throwable $exception) {
            $this->logger->error('Lead event was not published: ' . $exception->getMessage());

            return false;
        }
    }
}
