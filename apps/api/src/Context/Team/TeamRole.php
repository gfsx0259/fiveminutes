<?php

declare(strict_types=1);

namespace App\Context\Team;

enum TeamRole: string
{
    case View = 'view';
    case Edit = 'edit';
    case Finance = 'finance';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Viewer',
            self::Edit => 'Editor',
            self::Finance => 'Finance',
            self::Full => 'Team lead',
        };
    }
}
