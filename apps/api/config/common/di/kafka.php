<?php

declare(strict_types=1);

use App\Context\Crm\CrmJobCodec;
use App\Context\Crm\CrmJobInboxes;
use App\Context\Crm\CrmJobQueue;
use App\Context\Lead\LeadEventCodec;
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
use App\Infrastructure\Kafka\KafkaConnection;
use App\Infrastructure\Kafka\KafkaProducer;

return [
    KafkaConnection::class => static fn (): KafkaConnection => KafkaConnection::fromEnv($_ENV),
    KafkaProducer::class => static fn (KafkaConnection $kafka): KafkaProducer => $kafka->producer(),

    LeadQueue::class => static fn (KafkaProducer $producer, MinedLeadMessage $message): LeadQueue => new LeadQueue(
        $producer,
        $message,
        $_ENV['RIDER_KAFKA_MATCHER_TOPIC'] ?? 'rider.leads',
    ),
    LeadInbox::class => static fn (KafkaConnection $kafka, MinedLeadMessage $message): LeadInbox => new LeadInbox(
        $kafka->consumer(
            $_ENV['RIDER_KAFKA_MATCHER_TOPIC'] ?? 'rider.leads',
            $_ENV['RIDER_KAFKA_MATCHER_GROUP'] ?? 'rider-matcher',
            fromBeginning: true,
        ),
        $message,
    ),

    SettlementQueue::class => static fn (KafkaProducer $producer): SettlementQueue => new SettlementQueue(
        $producer,
        $_ENV['RIDER_KAFKA_SETTLEMENT_TOPIC'] ?? 'rider.lead.settlement',
    ),
    SettlementInbox::class => static fn (KafkaConnection $kafka): SettlementInbox => new SettlementInbox(
        $kafka->consumer(
            $_ENV['RIDER_KAFKA_SETTLEMENT_TOPIC'] ?? 'rider.lead.settlement',
            $_ENV['RIDER_KAFKA_SETTLEMENT_GROUP'] ?? 'rider-balance',
            fromBeginning: true,
        ),
    ),

    LeadEventQueue::class => static fn (KafkaProducer $producer, LeadEventCodec $codec): LeadEventQueue => new LeadEventQueue(
        $producer,
        $codec,
        $_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events',
    ),
    LeadEventInbox::class => static fn (KafkaConnection $kafka, LeadEventCodec $codec): LeadEventInbox => new LeadEventInbox(
        $kafka->consumer(
            $_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events',
            $_ENV['RIDER_KAFKA_POSTBACK_DISPATCH_GROUP'] ?? 'rider-postback-dispatch',
        ),
        $codec,
    ),
    LeadEventInboxes::class => static fn (KafkaConnection $kafka, LeadEventCodec $codec): LeadEventInboxes => new LeadEventInboxes(
        $codec,
        $kafka,
        $_ENV['RIDER_KAFKA_EVENTS_TOPIC'] ?? 'rider.lead.events',
    ),

    PostbackJobQueue::class => static fn (KafkaProducer $producer, PostbackJobCodec $codec): PostbackJobQueue => new PostbackJobQueue(
        $producer,
        $codec,
        $_ENV['RIDER_KAFKA_POSTBACK_TOPIC'] ?? 'rider.postback',
    ),
    PostbackJobInboxes::class => static fn (KafkaConnection $kafka, PostbackJobCodec $codec): PostbackJobInboxes => new PostbackJobInboxes(
        $codec,
        $kafka,
        $_ENV['RIDER_KAFKA_POSTBACK_TOPIC'] ?? 'rider.postback',
        $_ENV['RIDER_KAFKA_POSTBACK_GROUP'] ?? 'rider-postback',
    ),

    CrmJobQueue::class => static fn (KafkaProducer $producer, CrmJobCodec $codec): CrmJobQueue => new CrmJobQueue(
        $producer,
        $codec,
        $_ENV['RIDER_KAFKA_CRM_TOPIC'] ?? 'rider.crm',
    ),
    CrmJobInboxes::class => static fn (KafkaConnection $kafka, CrmJobCodec $codec): CrmJobInboxes => new CrmJobInboxes(
        $codec,
        $kafka,
        $_ENV['RIDER_KAFKA_CRM_TOPIC'] ?? 'rider.crm',
        $_ENV['RIDER_KAFKA_CRM_GROUP'] ?? 'rider-crm',
    ),
];
