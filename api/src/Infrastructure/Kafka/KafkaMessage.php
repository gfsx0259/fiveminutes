<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use RdKafka\Message;

/**
 * A message taken from a topic. It is handed back to the consumer to acknowledge it.
 */
final readonly class KafkaMessage
{
    public function __construct(
        public ?string $value,
        public ?string $key,
        public string $topic,
        public string $group,
        private Message $raw,
    ) {}

    public function raw(): Message
    {
        return $this->raw;
    }
}
