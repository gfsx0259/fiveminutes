<?php

declare(strict_types=1);

namespace App\Context\Task;

final readonly class SignalWords
{
    private const int MINUTE = 60_000;
    private const int HOUR = 3_600_000;
    private const int DAY = 86_400_000;

    public function dollars(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }

    public function span(int $milliseconds): string
    {
        if ($milliseconds < self::HOUR) {
            return max(1, intdiv($milliseconds, self::MINUTE)) . ' min';
        }
        if ($milliseconds < 2 * self::DAY) {
            return intdiv($milliseconds, self::HOUR) . ' h';
        }

        return intdiv($milliseconds, self::DAY) . ' days';
    }

    public function masked(string $address): string
    {
        return mb_strlen($address) > 14 ? mb_substr($address, 0, 6) . '...' . mb_substr($address, -4) : $address;
    }
}
