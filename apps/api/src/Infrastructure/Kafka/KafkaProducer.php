<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use RdKafka\Conf;
use RdKafka\Message;
use RdKafka\Producer;
use RdKafka\ProducerTopic;

/**
 * Sends a message and waits until the cluster has accepted it, so a caller that got no exception knows the message is stored.
 *
 * The producer is idempotent: librdkafka retries a failed send by itself and the broker drops the duplicate.
 */
final class KafkaProducer
{
    public const string GROUP_HEADER = 'rider-group';

    private const DELIVERY_TIMEOUT_MS = 10_000;

    private ?Producer $producer = null;

    /** @var array<string, ProducerTopic> */
    private array $topics = [];

    private ?string $failure = null;

    public function __construct(private readonly Conf $conf) {}

    public function send(string $topic, string $value, string $key, ?string $group = null): void
    {
        $producer = $this->connection();
        $this->failure = null;

        $this->topics[$topic] ??= $producer->newTopic($topic);
        $this->topics[$topic]->producev(\RD_KAFKA_PARTITION_UA, 0, $value, $key, $group === null ? null : [self::GROUP_HEADER => $group]);
        $producer->poll(0);

        if ($producer->flush(self::DELIVERY_TIMEOUT_MS) !== \RD_KAFKA_RESP_ERR_NO_ERROR) {
            throw new KafkaException(sprintf('Message to "%s" was not delivered in time', $topic));
        }
        if ($this->failure !== null) {
            throw new KafkaException(sprintf('Message to "%s" was rejected: %s', $topic, $this->failure));
        }
    }

    private function connection(): Producer
    {
        if ($this->producer !== null) {
            return $this->producer;
        }

        $this->conf->set('enable.idempotence', 'true');
        $this->conf->set('message.timeout.ms', (string) self::DELIVERY_TIMEOUT_MS);
        $this->conf->setDrMsgCb(function (Producer $producer, Message $message): void {
            if ($message->err !== \RD_KAFKA_RESP_ERR_NO_ERROR) {
                $this->failure = $message->errstr();
            }
        });

        return $this->producer = new Producer($this->conf);
    }
}
