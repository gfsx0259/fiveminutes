<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Infrastructure\Kafka\KafkaProducer;

final readonly class LeadEventQueue
{
    public function __construct(
        private KafkaProducer $producer,
        private LeadEventCodec $codec,
        private string $topic,
    ) {}

    public function publish(LeadEvent $event): void
    {
        $this->producer->send($this->topic, $this->codec->encode($event), $event->leadUuid ?? $event->organizationId);
    }
}
