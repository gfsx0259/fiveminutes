<?php

declare(strict_types=1);

namespace App\Kafka;

use Closure;
use longlang\phpkafka\Producer\Producer;
use longlang\phpkafka\Producer\ProducerConfig;
use Throwable;

/**
 * A producer that survives a dropped connection.
 *
 * The broker closes idle connections, but phpkafka only finds out on the next send, as an EOF. The API worker
 * and the consumers live for hours, so the first message after a quiet period used to fail. This opens the
 * connection on first use and, when a send fails, reconnects and sends once more.
 */
final class KafkaProducer
{
    private ?Producer $producer = null;

    /**
     * @param Closure(): Producer $connect
     */
    public function __construct(private readonly Closure $connect) {}

    public static function connectTo(string $broker): self
    {
        return new self(static function () use ($broker): Producer {
            $config = new ProducerConfig();
            $config->setBootstrapServer($broker);
            $config->setUpdateBrokers(true);
            $config->setAcks(-1);
            $config->setConnectTimeout(5);
            $config->setSendTimeout(5);
            $config->setRecvTimeout(5);

            return new Producer($config);
        });
    }

    public function send(string $topic, string $value, string $key): void
    {
        try {
            $this->connection()->send($topic, $value, $key);
        } catch (Throwable) {
            $this->drop();
            $this->connection()->send($topic, $value, $key);
        }
    }

    private function connection(): Producer
    {
        return $this->producer ??= ($this->connect)();
    }

    private function drop(): void
    {
        $producer = $this->producer;
        $this->producer = null;
        if ($producer === null) {
            return;
        }
        try {
            $producer->close();
        } catch (Throwable) {
            // The connection is already gone.
        }
    }
}
