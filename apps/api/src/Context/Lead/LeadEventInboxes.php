<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Infrastructure\Kafka\KafkaConnection;

/**
 * Opens a consumer of the events topic for a consumer group, so every subscriber reads all events on its own offsets.
 */
final readonly class LeadEventInboxes
{
    public function __construct(
        private LeadEventCodec $codec,
        private KafkaConnection $kafka,
        private string $topic,
    ) {}

    public function open(string $group): LeadEventInbox
    {
        return new LeadEventInbox($this->kafka->consumer($this->topic, $group), $this->codec);
    }
}
