<?php

declare(strict_types=1);

namespace App\Context\Postback;

enum PostbackEvent: string
{
    case Rejected = 'lead.rejected';
    case Accepted = 'lead.accepted';
    case Sold = 'lead.sold';
    case Converted = 'lead.converted';

    public function label(): string
    {
        return match ($this) {
            self::Rejected => 'Lead rejected',
            self::Accepted => 'Lead accepted',
            self::Sold => 'Lead sold',
            self::Converted => 'Conversion received',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Rejected => 'The lead failed validation and was not stored',
            self::Accepted => 'The lead passed validation and entered the market',
            self::Sold => 'The lead was sold into an order',
            self::Converted => 'The partner\'s CRM reported the result of the lead: deposit yes or no',
        };
    }

    /**
     * Macros that carry a value only for part of the events.
     *
     * @return list<string>
     */
    public function macros(): array
    {
        $common = [
            'event.name', 'event.at',
            'lead.email', 'lead.phone', 'lead.first_name', 'lead.last_name',
            'lead.country_code', 'lead.traffic_source', 'lead.vertical',
            'lead.age', 'lead.gender', 'lead.ip', 'lead.is_test',
        ];

        return match ($this) {
            self::Rejected => [...$common, 'lead.errors'],
            self::Accepted => [...$common, 'lead.uuid', 'lead.status', 'lead.created_at'],
            self::Sold => [...$common, 'lead.uuid', 'lead.status', 'lead.created_at', 'lead.price', 'lead.order_id', 'lead.sold_at'],
            self::Converted => [...$common, 'lead.uuid', 'lead.status', 'lead.created_at', 'lead.price', 'lead.order_id', 'lead.sold_at', 'lead.deposit', 'lead.client_status'],
        };
    }
}
