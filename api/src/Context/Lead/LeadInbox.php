<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Kafka\KafkaConsumer;

/**
 * @extends Inbox<Lead>
 */
final class LeadInbox extends Inbox
{
    public function __construct(
        KafkaConsumer $consumer,
        private readonly MinedLeadMessage $message,
    ) {
        parent::__construct($consumer);
    }

    protected function decode(string $payload): Lead
    {
        return $this->message->decode($payload);
    }
}
