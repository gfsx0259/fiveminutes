<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

use InvalidArgumentException;
use Throwable;

final class BrokenMessageException extends InvalidArgumentException
{
    public function __construct(public readonly KafkaMessage $source, Throwable $previous)
    {
        parent::__construct($previous->getMessage(), 0, $previous);
    }
}
