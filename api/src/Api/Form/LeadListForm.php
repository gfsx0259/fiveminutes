<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Lead\LeadListQuery;
use App\Context\Lead\LeadSearchClause;
use DateTimeImmutable;
use DateTimeZone;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Regex;

#[FromQuery]
final class LeadListForm extends AbstractInput
{
    public function __construct(
        #[Integer(min: 1, notNumberMessage: 'Page must be a whole number', lessThanMinMessage: 'Page must be at least 1')]
        public readonly int $page = 1,
        #[Integer(min: 0, max: 2000, notNumberMessage: 'Page size must be a whole number', greaterThanMaxMessage: 'Page size must be at most 2000')]
        public readonly int $perPage = 0,
        #[Integer(min: 0, notNumberMessage: 'The start of the period must be a time in milliseconds')]
        public readonly int $from = 0,
        #[Integer(min: 0, notNumberMessage: 'The end of the period must be a time in milliseconds')]
        public readonly int $to = 0,
        #[In(values: ['', '1'], message: 'Review must be 1 or empty')]
        public readonly string $review = '',
        #[Length(max: 64, greaterThanMaxMessage: 'Lead ID must be 64 characters or fewer')]
        public readonly string $lead = '',
        #[Length(max: 64, greaterThanMaxMessage: 'Order must be 64 characters or fewer')]
        public readonly string $order = '',
        #[Regex(pattern: '/^[a-z0-9_,-]*$/', message: 'Verticals must be a comma separated list')]
        public readonly string $verticals = '',
        #[Regex(pattern: '/^[A-Za-z,]*$/', message: 'Countries must be a comma separated list of ISO codes')]
        public readonly string $countries = '',
        #[Regex(pattern: '/^[a-z0-9_.,-]*$/', message: 'Traffic sources must be a comma separated list')]
        public readonly string $traffics = '',
        #[Regex(pattern: '/^[a-z_,]*$/', message: 'Statuses must be a comma separated list')]
        public readonly string $statuses = '',
        #[Length(max: 128, greaterThanMaxMessage: 'Phone must be 128 characters or fewer')]
        public readonly string $phone = '',
        #[Length(max: 128, greaterThanMaxMessage: 'Name must be 128 characters or fewer')]
        public readonly string $name = '',
        #[Length(max: 255, greaterThanMaxMessage: 'Email must be 255 characters or fewer')]
        public readonly string $email = '',
        #[Length(max: 128, greaterThanMaxMessage: 'Client status must be 128 characters or fewer')]
        public readonly string $clientStatus = '',
        #[In(values: ['', 'yes', 'no'], message: 'Deposit must be yes, no or empty')]
        public readonly string $deposit = '',
        #[Length(max: 255, greaterThanMaxMessage: 'Partner must be 255 characters or fewer')]
        public readonly string $partner = '',
        #[Length(max: 255, greaterThanMaxMessage: 'Affiliate must be 255 characters or fewer')]
        public readonly string $affiliate = '',
        /** JSON list of {field, op|operator, value} for the universal search row. */
        #[Length(max: 8000, greaterThanMaxMessage: 'Search is too long')]
        public readonly string $search = '',
        #[Regex(pattern: '/^[a-zA-Z]*$/', message: 'Sort must be a column name')]
        public readonly string $sort = '',
        #[In(values: ['', 'asc', 'desc'], message: 'Direction must be asc or desc')]
        public readonly string $direction = '',
    ) {}

    public function paged(): bool
    {
        return $this->perPage > 0;
    }

    public function query(): LeadListQuery
    {
        return new LeadListQuery(
            offset: ($this->page - 1) * $this->perPage,
            limit: $this->perPage,
            from: $this->moment($this->from),
            to: $this->moment($this->to),
            review: $this->review === '1',
            leadId: $this->lead,
            orderId: $this->order,
            verticals: $this->list($this->verticals),
            countries: array_map(strtoupper(...), $this->list($this->countries)),
            traffics: $this->list($this->traffics),
            statuses: $this->list($this->statuses),
            phone: $this->phone,
            name: $this->name,
            email: $this->email,
            clientStatus: $this->clientStatus,
            deposit: $this->deposit === '' ? null : $this->deposit === 'yes',
            search: $this->searchClauses(),
            sort: $this->sort,
            descending: $this->direction === 'desc',
        );
    }

    public function partner(): string
    {
        return trim($this->partner);
    }

    public function affiliate(): string
    {
        return trim($this->affiliate);
    }

    /**
     * @return list<LeadSearchClause>
     */
    public function searchClauses(): array
    {
        $raw = trim($this->search);
        if ($raw === '') {
            return [];
        }
        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return LeadSearchClause::listFrom($decoded);
    }

    private function moment(int $milliseconds): ?DateTimeImmutable
    {
        if ($milliseconds === 0) {
            return null;
        }

        return (new DateTimeImmutable('@' . intdiv($milliseconds, 1000)))
            ->modify('+' . ($milliseconds % 1000) . ' milliseconds')
            ->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * @return list<string>
     */
    private function list(string $value): array
    {
        return array_values(array_unique(array_filter(explode(',', $value), static fn (string $item): bool => $item !== '')));
    }
}
