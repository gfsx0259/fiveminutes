<?php

declare(strict_types=1);

namespace App\Context\Lead;

use DateTimeImmutable;

final readonly class LeadListQuery
{
    /**
     * @param list<string> $verticals
     * @param list<string> $countries
     * @param list<string> $traffics
     * @param list<string> $statuses
     */
    public function __construct(
        public int $offset = 0,
        public int $limit = 100,
        public ?DateTimeImmutable $from = null,
        public ?DateTimeImmutable $to = null,
        public bool $review = false,
        public string $leadId = '',
        public string $orderId = '',
        public array $verticals = [],
        public array $countries = [],
        public array $traffics = [],
        public array $statuses = [],
        public string $phone = '',
        public string $name = '',
        public string $email = '',
        public string $clientStatus = '',
        public ?bool $deposit = null,
        public string $sort = '',
        public bool $descending = false,
    ) {}

    public function searchesContacts(): bool
    {
        return trim($this->phone) !== '' || trim($this->name) !== '' || trim($this->email) !== '';
    }
}
