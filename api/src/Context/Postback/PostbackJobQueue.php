<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Infrastructure\Kafka\KafkaProducer;

final readonly class PostbackJobQueue
{
    public function __construct(
        private KafkaProducer $producer,
        private PostbackJobCodec $codec,
        private string $topicBase,
    ) {}

    public function publish(PostbackStage $stage, PostbackJob $job): void
    {
        $this->producer->send($stage->topic($this->topicBase), $this->codec->encode($job), $job->postbackId);
    }
}
