<?php

declare(strict_types=1);

namespace App\Context\Report;

use DateTimeImmutable;
use DateTimeZone;

final readonly class ReportWindow
{
    public function __construct(
        public DateTimeZone $zone,
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {}

    public function fromMs(): int
    {
        return (int) $this->from->format('U') * 1000;
    }

    public function toMs(): int
    {
        return (int) $this->to->format('U') * 1000;
    }

    public function zoneName(): string
    {
        return $this->zone->getName();
    }

    public function fromUtc(): string
    {
        return $this->from->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function toUtc(): string
    {
        return $this->to->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function pgDay(string $column): string
    {
        return sprintf(
            "(extract(epoch FROM date_trunc('day', %s AT TIME ZONE '%s') AT TIME ZONE '%s') * 1000)::bigint",
            $column,
            $this->zoneName(),
            $this->zoneName(),
        );
    }

    public function chDay(string $column): string
    {
        return sprintf("toUnixTimestamp(toStartOfDay(%s, '%s')) * 1000", $column, $this->zoneName());
    }
}
