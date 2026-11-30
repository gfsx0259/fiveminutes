<?php

declare(strict_types=1);

namespace App\Context\Lead;

use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;

/**
 * Opens a consumer of the events topic for a consumer group, so every subscriber reads all events on its own offsets.
 */
final readonly class LeadEventInboxes
{
    public function __construct(
        private LeadEventCodec $codec,
        private string $broker,
        private string $topic,
    ) {}

    public function open(string $group): LeadEventInbox
    {
        $config = new ConsumerConfig();
        $config->setBootstrapServer($this->broker);
        $config->setUpdateBrokers(true);
        $config->setGroupId($group);
        $config->setTopic($this->topic);
        $config->setAutoCommit(false);
        $config->setAutoCreateTopic(true);
        $config->setInterval(0.2);

        return new LeadEventInbox(new Consumer($config), $this->codec);
    }
}
