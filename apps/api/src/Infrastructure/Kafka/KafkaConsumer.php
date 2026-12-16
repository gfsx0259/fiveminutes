<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use RdKafka\Conf;
use RdKafka\KafkaConsumer as Client;
use Throwable;

/**
 * Takes messages of one topic one by one. A message stays in the group until it is acknowledged.
 */
final class KafkaConsumer
{
    private ?Client $client = null;

    public function __construct(
        private readonly Conf $conf,
        private readonly string $topic,
        private readonly string $group,
    ) {}

    /**
     * The next message, or null if none arrived within the timeout.
     */
    public function consume(int $timeoutMs = 500): ?KafkaMessage
    {
        $message = $this->connection()->consume($timeoutMs);

        switch ($message->err) {
            case \RD_KAFKA_RESP_ERR_NO_ERROR:
                return $this->accepted(new KafkaMessage($message->payload, $message->key, $this->topic, $this->group, $message));
            case \RD_KAFKA_RESP_ERR__PARTITION_EOF:
            case \RD_KAFKA_RESP_ERR__TIMED_OUT:
            case \RD_KAFKA_RESP_ERR__TRANSPORT:
                return null;
            case \RD_KAFKA_RESP_ERR_UNKNOWN_TOPIC_OR_PART:
                // A retry topic is created with the first message that fails, so a consumer may start before it exists.
                return null;
            default:
                throw new KafkaException($message->errstr(), $message->err);
        }
    }

    private function accepted(KafkaMessage $message): ?KafkaMessage
    {
        $group = $message->raw()->headers[KafkaProducer::GROUP_HEADER] ?? null;

        return !is_string($group) || $group === $this->group ? $message : null;
    }

    public function ack(KafkaMessage $message): void
    {
        $this->connection()->commit($message->raw());
    }

    public function __destruct()
    {
        if ($this->client === null) {
            return;
        }
        try {
            // Leaves the group at once, so the other consumers do not wait for the session to expire.
            $this->client->close();
        } catch (Throwable) {
            // The connection is already gone.
        }
        $this->client = null;
    }

    private function connection(): Client
    {
        if ($this->client === null) {
            $client = new Client($this->conf);
            $client->subscribe([$this->topic]);
            $this->client = $client;
        }

        return $this->client;
    }
}
