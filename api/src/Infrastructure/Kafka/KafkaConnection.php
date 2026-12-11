<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use RdKafka\Conf;

/**
 * The only place that knows how to reach the cluster: brokers, security protocol and SASL credentials.
 * Everything else asks it for a producer or a consumer of a topic.
 */
final class KafkaConnection
{
    private ?KafkaProducer $producer = null;

    public function __construct(
        private readonly string $brokers,
        private readonly string $securityProtocol = 'PLAINTEXT',
        private readonly string $saslMechanism = 'PLAIN',
        private readonly string $saslUsername = '',
        private readonly string $saslPassword = '',
    ) {}

    /**
     * @param array<string, mixed> $env
     */
    public static function fromEnv(array $env): self
    {
        return new self(
            (string) $env['RIDER_KAFKA_BROKERS'],
            (string) ($env['RIDER_KAFKA_SECURITY_PROTOCOL'] ?? 'PLAINTEXT'),
            (string) ($env['RIDER_KAFKA_SASL_MECHANISM'] ?? 'PLAIN'),
            (string) ($env['RIDER_KAFKA_SASL_USERNAME'] ?? ''),
            (string) ($env['RIDER_KAFKA_SASL_PASSWORD'] ?? ''),
        );
    }

    /**
     * One producer for the whole process: librdkafka keeps the connections and reconnects by itself.
     */
    public function producer(): KafkaProducer
    {
        return $this->producer ??= new KafkaProducer($this->conf());
    }

    /**
     * A consumer of one topic in a consumer group. A group that has no offset yet starts from the end of the topic,
     * so a new subscriber does not replay history; pass $fromBeginning to read what is already in the topic.
     *
     * @param int $maxPollSeconds how long the worker may hold a message without asking for the next one; a worker that
     *                            waits for a message to fall due must set it above the wait, or the group drops it
     */
    public function consumer(string $topic, string $group, int $maxPollSeconds = 300, bool $fromBeginning = false): KafkaConsumer
    {
        $conf = $this->conf();
        $conf->set('group.id', $group);
        $conf->set('enable.auto.commit', 'false');
        $conf->set('auto.offset.reset', $fromBeginning ? 'earliest' : 'latest');
        $conf->set('allow.auto.create.topics', 'true');
        $conf->set('max.poll.interval.ms', (string) (max(300, $maxPollSeconds) * 1000));

        return new KafkaConsumer($conf, $topic, $group);
    }

    private function conf(): Conf
    {
        $conf = new Conf();
        $conf->set('bootstrap.servers', $this->brokers);
        $conf->set('security.protocol', $this->securityProtocol);
        if (str_starts_with(strtoupper($this->securityProtocol), 'SASL_')) {
            $conf->set('sasl.mechanism', $this->saslMechanism);
            $conf->set('sasl.username', $this->saslUsername);
            $conf->set('sasl.password', $this->saslPassword);
        }

        return $conf;
    }
}
