<?php

declare(strict_types=1);

namespace App\Context\Task;

use DomainException;

final class TaskMissingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('The task was not found');
    }
}
