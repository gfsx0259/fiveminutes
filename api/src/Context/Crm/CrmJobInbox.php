<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Kafka\KafkaConsumer;

/**
 * @extends Inbox<CrmJob>
 */
final class CrmJobInbox extends Inbox
{
    public function __construct(
        KafkaConsumer $consumer,
        private readonly CrmJobCodec $codec,
    ) {
        parent::__construct($consumer);
    }

    protected function decode(string $payload): CrmJob
    {
        return $this->codec->decode($payload);
    }
}
