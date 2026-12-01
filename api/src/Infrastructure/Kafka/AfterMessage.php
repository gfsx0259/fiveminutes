<?php

declare(strict_types=1);

namespace App\Infrastructure\Kafka;

/**
 * A queue consumer is done with one message, successfully or not. It is the worker's counterpart of the end of an HTTP request:
 * listeners use it to forget whatever the message left in the memory of a long-running process.
 */
final readonly class AfterMessage {}
