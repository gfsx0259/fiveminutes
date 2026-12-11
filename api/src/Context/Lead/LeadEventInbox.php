<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Kafka\KafkaConsumer;

/**
 * @extends Inbox<LeadEvent>
 */
final class LeadEventInbox extends Inbox
{
    public function __construct(
        KafkaConsumer $consumer,
        private readonly LeadEventCodec $codec,
    ) {
        parent::__construct($consumer);
    }

    protected function decode(string $payload): LeadEvent
    {
        return $this->codec->decode($payload);
    }
}
