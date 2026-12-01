<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Kafka\KafkaProducer;

final readonly class CrmJobQueue
{
    public function __construct(
        private KafkaProducer $producer,
        private CrmJobCodec $codec,
        private string $topicBase,
    ) {}

    public function publish(CrmStage $stage, CrmJob $job): void
    {
        // One connection goes through one partition, so a slow CRM never reorders its own leads.
        $this->producer->send($stage->topic($this->topicBase), $this->codec->encode($job), $job->connectionId);
    }
}
