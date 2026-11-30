<?php

declare(strict_types=1);

namespace App\Context\Crm;

use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;

/**
 * Opens a consumer on the topic of one stage. Each stage has its own consumer group, so the stages never share offsets.
 */
final readonly class CrmJobInboxes
{
    public function __construct(
        private CrmJobCodec $codec,
        private string $broker,
        private string $topicBase,
        private string $groupBase,
    ) {}

    public function open(CrmStage $stage): CrmJobInbox
    {
        $config = new ConsumerConfig();
        $config->setBootstrapServer($this->broker);
        $config->setUpdateBrokers(true);
        $config->setGroupId($this->groupBase . '.' . $stage->value);
        $config->setTopic($stage->topic($this->topicBase));
        $config->setAutoCommit(false);
        $config->setAutoCreateTopic(true);
        $config->setInterval(0.2);
        // A consumer that waits for a message to fall due does not poll, so the session must outlive the wait.
        $config->setSessionTimeout(max(60, $stage->delay() + 90));
        $config->setRebalanceTimeout(max(60, $stage->delay() + 90));

        return new CrmJobInbox(new Consumer($config), $this->codec);
    }
}
