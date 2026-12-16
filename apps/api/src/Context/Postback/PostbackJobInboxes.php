<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Infrastructure\Kafka\KafkaConnection;

/**
 * Opens a consumer on the topic of one stage. Each stage has its own consumer group, so the stages never share offsets.
 */
final readonly class PostbackJobInboxes
{
    public function __construct(
        private PostbackJobCodec $codec,
        private KafkaConnection $kafka,
        private string $topicBase,
        private string $groupBase,
    ) {}

    public function open(PostbackStage $stage): PostbackJobInbox
    {
        // A consumer that waits for a message to fall due does not poll, so the group must allow the wait.
        $consumer = $this->kafka->consumer(
            $stage->topic($this->topicBase),
            $this->groupBase . '.' . $stage->value,
            $stage->delay() + 90,
            fromBeginning: true,
        );

        return new PostbackJobInbox($consumer, $this->codec);
    }
}
