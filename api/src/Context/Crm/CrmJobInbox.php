<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Kafka\KafkaConsumer;
use App\Infrastructure\Kafka\KafkaMessage;
use InvalidArgumentException;
use JsonException;

final class CrmJobInbox
{
    private ?KafkaMessage $pending = null;

    public function __construct(
        private readonly KafkaConsumer $consumer,
        private readonly CrmJobCodec $codec,
    ) {}

    public function pull(): ?CrmJob
    {
        $message = $this->consumer->consume();
        if ($message === null || $message->value === null || $message->value === '') {
            return null;
        }

        try {
            $job = $this->codec->decode($message->value);
        } catch (JsonException | InvalidArgumentException $exception) {
            $this->consumer->ack($message);
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }

        $this->pending = $message;

        return $job;
    }

    public function ack(): void
    {
        if ($this->pending === null) {
            return;
        }

        $this->consumer->ack($this->pending);
        $this->pending = null;
    }
}
