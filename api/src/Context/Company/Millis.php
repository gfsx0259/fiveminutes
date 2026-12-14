<?php

declare(strict_types=1);

namespace App\Context\Company;

use DateTimeImmutable;
use DateTimeInterface;

final readonly class Millis
{
    public function of(DateTimeInterface $at): int
    {
        return (int) $at->format('Uv');
    }

    public function ofText(string $at): int
    {
        return $this->of(new DateTimeImmutable($at));
    }
}
