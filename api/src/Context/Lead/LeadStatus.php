<?php

declare(strict_types=1);

namespace App\Context\Lead;

enum LeadStatus: string
{
    /** Accepted by API and not yet placed by the matcher. Not written to ClickHouse. */
    case New = 'new';

    /** Sold into an accepted order. */
    case Sold = 'sold';

    /** On the buyer's shelf: nowhere to sell right now. */
    case InStock = 'in_stock';

    /** Taken off the shelf by an admin (soft-delete). Kept in ClickHouse for audit. */
    case Removed = 'removed';

    /**
     * Placement from a stored row. Legacy ClickHouse values (delivered / approved / rejected)
     * collapse to sold — the matching flag is restored by {@see LeadRepository}.
     */
    public static function fromStored(string $raw): self
    {
        return match ($raw) {
            'delivered', 'approved', 'rejected' => self::Sold,
            default => self::from($raw),
        };
    }
}
