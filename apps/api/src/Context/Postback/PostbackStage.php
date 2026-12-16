<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * A step of one delivery. The first try goes through the main topic; a failed one waits a minute in the retry topic
 * and is tried once more. The topic holds a single delay, so its oldest message is always the first to fall due.
 */
enum PostbackStage: string
{
    case First = 'deliveries';
    case After1Minute = 'retry.1m';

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
            self::After1Minute => 60,
        };
    }

    public function attempt(): int
    {
        return match ($this) {
            self::First => 1,
            self::After1Minute => 2,
        };
    }

    /**
     * The topic for a delivery that failed on this stage. Null means the delivery gives up.
     */
    public function onFailure(): ?self
    {
        return match ($this) {
            self::First => self::After1Minute,
            self::After1Minute => null,
        };
    }
}
