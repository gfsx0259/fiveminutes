<?php

declare(strict_types=1);

namespace App\Context\Task;

enum TaskStatus: string
{
    case New = 'new';
    case Taken = 'taken';
    case Done = 'done';
}
