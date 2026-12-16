<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Kafka\KafkaConsumer;

/**
 * @extends Inbox<PostbackJob>
 */
final class PostbackJobInbox extends Inbox
{
    public function __construct(
        KafkaConsumer $consumer,
        private readonly PostbackJobCodec $codec,
    ) {
        parent::__construct($consumer);
    }

    protected function decode(string $payload): PostbackJob
    {
        return $this->codec->decode($payload);
    }
}
