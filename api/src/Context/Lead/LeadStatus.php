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
}
