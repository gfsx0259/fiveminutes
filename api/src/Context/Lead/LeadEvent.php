<?php

declare(strict_types=1);

namespace App\Context\Lead;

use DateTimeImmutable;

/**
 * Something that happened to a lead, or to a lead that never became one.
 * It travels through the events topic, so any part of the app can subscribe to it.
 */
final readonly class LeadEvent
{
    /**
     * @param list<string> $participants Accounts that took part in the lead: its buyer and its seller
     * @param array<string, string> $data Flat snapshot of the event, like `lead.email` => `ada@example.com`
     */
    public function __construct(
        public string $name,
        public string $organizationId,
        public array $participants,
        public ?string $leadUuid,
        public bool $isTest,
        public DateTimeImmutable $at,
        public array $data,
    ) {}
}
