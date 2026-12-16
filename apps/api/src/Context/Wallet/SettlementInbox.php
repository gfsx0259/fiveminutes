<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Infrastructure\Kafka\KafkaConsumer;
use Throwable;

final readonly class SettlementInbox
{
    public function __construct(private KafkaConsumer $consumer) {}

    public function pull(): ?SettlementInboxItem
    {
        $message = $this->consumer->consume();
        if ($message === null || $message->value === null || $message->value === '') {
            return null;
        }

        try {
            $payload = LeadSettlementMessage::decode($message->value);
        } catch (Throwable $exception) {
            $payload = $exception;
        }

        return new SettlementInboxItem($payload, $this->consumer, $message);
    }
}
