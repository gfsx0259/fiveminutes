<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Kafka\KafkaConsumer;
use App\Kafka\KafkaMessage;

final readonly class SettlementInboxItem
{
    public function __construct(
        public SettlementPayload $payload,
        private KafkaConsumer $consumer,
        private KafkaMessage $message,
    ) {}

    public function ack(): void
    {
        $this->consumer->ack($this->message);
    }
}