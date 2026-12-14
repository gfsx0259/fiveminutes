<?php

declare(strict_types=1);

namespace App\Context\Report;

use App\Clock;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

final readonly class ReportWindows
{
    public function __construct(private Clock $clock) {}

    public function ofDays(int $days, string $zoneName): ReportWindow
    {
        $zone = $this->zone($zoneName);
        $now = $this->clock->now()->setTimezone($zone);
        $from = $now->setTime(0, 0)->modify(sprintf('-%d days', max(0, $days - 1)));

        return new ReportWindow($zone, $from, $now->modify('+1 second'));
    }

    public function between(string $from, string $to, string $zoneName): ReportWindow
    {
        $zone = $this->zone($zoneName);
        $start = $this->instant($from, $zone);
        $end = $to === '' ? $this->clock->now()->setTimezone($zone)->modify('+1 second') : $this->instant($to, $zone);
        if ($end <= $start) {
            throw new InvalidArgumentException('The end of the period must be after its start');
        }

        return new ReportWindow($zone, $start, $end);
    }

    public function zone(string $name): DateTimeZone
    {
        $name = $name === '' ? 'UTC' : $name;
        if (preg_match('/^[A-Za-z0-9_+\/-]{1,64}$/', $name) !== 1) {
            throw new InvalidArgumentException('Time zone is not known');
        }
        try {
            return new DateTimeZone($name);
        } catch (Throwable) {
            throw new InvalidArgumentException('Time zone is not known');
        }
    }

    private function instant(string $value, DateTimeZone $zone): DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            throw new InvalidArgumentException('The start of the period is required');
        }
        if (ctype_digit($value)) {
            return (new DateTimeImmutable('@' . intdiv((int) $value, 1000)))->setTimezone($zone);
        }
        try {
            return new DateTimeImmutable($value, $zone);
        } catch (Throwable) {
            throw new InvalidArgumentException('Dates must be milliseconds or an ISO date');
        }
    }
}
