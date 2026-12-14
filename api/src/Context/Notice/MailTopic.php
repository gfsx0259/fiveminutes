<?php

declare(strict_types=1);

namespace App\Context\Notice;

enum MailTopic: string
{
    case Money = 'money';
    case Orders = 'orders';
    case Decisions = 'decisions';
}
