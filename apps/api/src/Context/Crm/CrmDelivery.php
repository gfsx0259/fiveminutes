<?php

declare(strict_types=1);

namespace App\Context\Crm;

use DateTimeImmutable;

/**
 * One row of the CRM journal: a try to push a lead, a run of the deposit poll, or a deposit it found.
 */
final readonly class CrmDelivery
{
    public const string PUSH = 'push';
    public const string PULL = 'pull';
    public const string DEPOSIT = 'deposit';

    public const string SENT = 'sent';
    public const string RETRY = 'retry';
    public const string FAILED = 'failed';
    public const string HELD = 'held';

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $id,
        public int $attempt,
        public string $connectionId,
        public string $organizationId,
        public ?string $leadUuid,
        public string $kind,
        public bool $isTest,
        public string $status,
        public string $method,
        public string $url,
        public array $headers,
        public string $body,
        public ?int $responseCode,
        public string $responseBody,
        public string $error,
        public string $externalId,
        public string $autologin,
        public int $durationMs,
        public ?DateTimeImmutable $nextAttemptAt,
        public DateTimeImmutable $createdAt,
    ) {}
}
