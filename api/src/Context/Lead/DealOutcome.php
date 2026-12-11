<?php

declare(strict_types=1);

namespace App\Context\Lead;

enum DealOutcome
{
    case Sold;
    case LeadTaken;
    case OrderClosed;
    case AccountStopped;
    case NotEnoughMoney;
}
