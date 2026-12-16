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
     * @param list<LeadSearchClause> $search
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
        public array $search = [],
        public string $sort = '',
        public bool $descending = false,
    ) {}

    public function searchesContacts(): bool
    {
        if (trim($this->phone) !== '' || trim($this->name) !== '' || trim($this->email) !== '') {
            return true;
        }
        foreach ($this->search as $clause) {
            if (in_array($clause->field, ['phone', 'email', 'first_name', 'last_name', 'name'], true)) {
                return true;
            }
        }

        return false;
    }
}
