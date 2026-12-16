<?php

declare(strict_types=1);

namespace App\Context\Notice;

use DomainException;

final class InviteNotSentException extends DomainException
{
    public function __construct(string $email, string $next)
    {
        parent::__construct(sprintf('%s is added, but the invitation letter was not sent. %s', $email, $next));
    }
}
