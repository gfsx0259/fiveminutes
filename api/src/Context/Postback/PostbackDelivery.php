<?php

declare(strict_types=1);

namespace App\Context\Postback;

use DateTimeImmutable;

/**
 * One try to send a postback, as the journal keeps it. A delivery with retries leaves one row per try.
 */
final readonly class PostbackDelivery
{
    public const string SENT = 'sent';
    public const string RETRY = 'retry';
    public const string FAILED = 'failed';

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $id,
        public int $attempt,
        public string $postbackId,
        public string $organizationId,
        public ?string $leadUuid,
        public string $event,
        public bool $isTest,
        public string $status,
        public string $method,
        public string $url,
        public array $headers,
        public string $body,
        public ?int $responseCode,
        public string $responseBody,
        public string $error,
        public int $durationMs,
        public ?DateTimeImmutable $nextAttemptAt,
        public DateTimeImmutable $createdAt,
    ) {}

    public function getEvent(): PostbackEvent
    {
        return PostbackEvent::from($this->event);
    }
}
