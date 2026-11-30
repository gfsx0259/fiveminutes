<?php

declare(strict_types=1);

use App\Context\Lead\LeadEventCodec;
use App\Context\Crm\CrmJobCodec;
use App\Context\Crm\CrmJobInboxes;
use App\Context\Crm\CrmJobQueue;
use App\Context\Lead\LeadEventInbox;
use App\Context\Lead\LeadEventInboxes;
use App\Context\Lead\LeadEventQueue;
use App\Context\Lead\LeadInbox;
use App\Context\Lead\LeadQueue;
use App\Context\Lead\MinedLeadMessage;
use App\Context\Postback\PostbackJobCodec;
use App\Context\Postback\PostbackJobInboxes;
use App\Context\Postback\PostbackJobQueue;
use App\Context\Wallet\SettlementInbox;
use App\Context\Wallet\SettlementQueue;
use App\Kafka\KafkaProducer;
use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;

return [
    LeadQueue::class => static function (MinedLeadMessage $message): LeadQueue {
        $topic = $_ENV['RIDER_KAFKA_MATCHER_TOPIC'] ?? 'rider.leads';

        return new LeadQueue(KafkaProducer::connectTo($_ENV['RIDER_KAFKA_BROKER']), $message, $topic);
    },
    LeadInbox::class => static function (MinedLeadMessage $message): LeadInbox {
        $config = new ConsumerConfig();
        $config->setBootstrapServer($_ENV['RIDER_KAFKA_BROKER']);
        $config->setUpdateBrokers(true);
        $config->setGroupId($_ENV['RIDER_KAFKA_MATCHER_GROUP'] ?? 'rider-matcher');
        $config->setTopic($_ENV['RIDER_KAFKA_MATCHER_TOPIC'] ?? 'rider.leads');
        $config->setAutoCommit(false);
        $config->setAutoCreateTopic(true);
        $config->setInterval(0.2);

        return new LeadInbox(new Consumer($config), $message);
    },
    SettlementQueue::class => static function (): SettlementQueue {
        $topic = $_ENV['RIDER_KAFKA_SETTLEMENT_TOPIC'] ?? 'rider.lead.settlement';

        return new SettlementQueue(KafkaProducer::connectTo($_ENV['RIDER_KAFKA_BROKER']), $topic);
    },
    SettlementInbox::class => static function (): SettlementInbox {
        $config = new ConsumerConfig();
        $config->setBootstrapServer($_ENV['RIDER_KAFKA_BROKER']);
        $config->setUpdateBrokers(true);
        $config->setGroupId($_ENV['RIDER_KAFKA_SETTLEMENT_GROUP'] ?? 'rider-balance');
        $config->setTopic($_ENV['RIDER_KAFKA_SETTLEMENT_TOPIC'] ?? 'rider.lead.settlement');
        $config->setAutoCommit(false);
        $config->setAutoCreateTopic(true);
        $config->setInterval(0.2);

        return new SettlementInbox(new Consumer($config));
    },
    LeadEventQueue::class => static function (LeadEventCodec $codec): LeadEventQueue {
        return new LeadEventQueue(KafkaProducer::connectTo($_ENV['RIDER_KAFKA_BROKER']), $codec, $_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events');
    },
    LeadEventInbox::class => static function (LeadEventCodec $codec): LeadEventInbox {
        $config = new ConsumerConfig();
        $config->setBootstrapServer($_ENV['RIDER_KAFKA_BROKER']);
        $config->setUpdateBrokers(true);
        $config->setGroupId($_ENV['RIDER_KAFKA_POSTBACK_DISPATCH_GROUP'] ?? 'rider-postback-dispatch');
        $config->setTopic($_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events');
        $config->setAutoCommit(false);
        $config->setAutoCreateTopic(true);
        $config->setInterval(0.2);

        return new LeadEventInbox(new Consumer($config), $codec);
    },
    PostbackJobQueue::class => static function (PostbackJobCodec $codec): PostbackJobQueue {
        return new PostbackJobQueue(KafkaProducer::connectTo($_ENV['RIDER_KAFKA_BROKER']), $codec, $_ENV['RIDER_KAFKA_POSTBACK_TOPIC'] ?? 'rider.postback');
    },
    PostbackJobInboxes::class => static fn (PostbackJobCodec $codec): PostbackJobInboxes => new PostbackJobInboxes(
        $codec,
        $_ENV['RIDER_KAFKA_BROKER'],
        $_ENV['RIDER_KAFKA_POSTBACK_TOPIC'] ?? 'rider.postback',
        $_ENV['RIDER_KAFKA_POSTBACK_GROUP'] ?? 'rider-postback',
    ),
    LeadEventInboxes::class => static fn (LeadEventCodec $codec): LeadEventInboxes => new LeadEventInboxes(
        $codec,
        $_ENV['RIDER_KAFKA_BROKER'],
        $_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events',
    ),
    CrmJobQueue::class => static function (CrmJobCodec $codec): CrmJobQueue {
        return new CrmJobQueue(KafkaProducer::connectTo($_ENV['RIDER_KAFKA_BROKER']), $codec, $_ENV['RIDER_KAFKA_CRM_TOPIC'] ?? 'rider.crm');
    },
    CrmJobInboxes::class => static fn (CrmJobCodec $codec): CrmJobInboxes => new CrmJobInboxes(
        $codec,
        $_ENV['RIDER_KAFKA_BROKER'],
        $_ENV['RIDER_KAFKA_CRM_TOPIC'] ?? 'rider.crm',
        $_ENV['RIDER_KAFKA_CRM_GROUP'] ?? 'rider-crm',
    ),
];
