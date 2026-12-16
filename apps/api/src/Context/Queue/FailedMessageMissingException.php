<?php

declare(strict_types=1);

namespace App\Context\Queue;

use DomainException;

final class FailedMessageMissingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Message not found');
    }
}
