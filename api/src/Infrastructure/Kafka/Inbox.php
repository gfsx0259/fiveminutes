<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use Throwable;

/**
 * @template TMessage of object
 */
abstract class Inbox
{
    private ?KafkaMessage $pending = null;

    public function __construct(private readonly KafkaConsumer $consumer) {}

    /**
     * @return TMessage
     */
    abstract protected function decode(string $payload): object;

    /**
     * @return TMessage|null
     */
    public function pull(): ?object
    {
        $message = $this->consumer->consume();
        if ($message === null || $message->value === null || $message->value === '') {
            return null;
        }

        $this->pending = $message;
        try {
            return $this->decode($message->value);
        } catch (Throwable $exception) {
            throw new BrokenMessageException($message, $exception);
        }
    }

    public function pending(): ?KafkaMessage
    {
        return $this->pending;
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
