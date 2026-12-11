<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Infrastructure\Kafka\KafkaConsumer;
use App\Infrastructure\Kafka\KafkaMessage;
use Throwable;

final readonly class SettlementInboxItem
{
    public function __construct(
        public SettlementPayload|Throwable $payload,
        private KafkaConsumer $consumer,
        public KafkaMessage $message,
    ) {}

    public function ack(): void
    {
        $this->consumer->ack($this->message);
    }
}
