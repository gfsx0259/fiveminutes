<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Infrastructure\Kafka\KafkaConsumer;
use InvalidArgumentException;
use JsonException;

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
        } catch (JsonException | InvalidArgumentException $exception) {
            $this->consumer->ack($message);

            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }

        return new SettlementInboxItem($payload, $this->consumer, $message);
    }
}