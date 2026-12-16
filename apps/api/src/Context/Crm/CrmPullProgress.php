<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Context\Postback\PostbackProbe;
use App\Context\Postback\PostbackRequest;

/**
 * Counters and the first and last exchange of one poll, filled while its pages are read.
 */
final class CrmPullProgress
{
    public int $requests = 0;
    public int $rows = 0;
    public ?PostbackRequest $first = null;
    public ?PostbackProbe $last = null;
}
