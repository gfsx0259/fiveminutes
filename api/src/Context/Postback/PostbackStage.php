<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * A step of one delivery. The first try goes through the main topic, a failed one waits in a retry topic.
 * Every retry topic holds a single delay, so the oldest message is always the first to fall due.
 */
enum PostbackStage: string
{
    case First = 'deliveries';
    case After30Seconds = 'retry.30s';
    case After5Minutes = 'retry.5m';

    public function topic(string $base): string
    {
        return $base . '.' . $this->value;
    }

    /**
     * Seconds a message waits in the topic before the try.
     */
    public function delay(): int
    {
        return match ($this) {
            self::First => 0,
            self::After30Seconds => 30,
            self::After5Minutes => 300,
        };
    }

    public function attempt(): int
    {
        return match ($this) {
            self::First => 1,
            self::After30Seconds => 2,
            self::After5Minutes => 3,
        };
    }

    /**
     * The topic for a delivery that failed on this stage. Null means the delivery gives up.
     */
    public function onFailure(): ?self
    {
        return match ($this) {
            self::First => self::After30Seconds,
            self::After30Seconds => self::After5Minutes,
            self::After5Minutes => null,
        };
    }
}
