<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Postback\PostbackRequest;
use DateTimeImmutable;

/**
 * Writes the CRM journal. Secrets of the connection never reach it: the request, the answer and the error are masked here.
 */
final readonly class CrmJournal
{
    public function __construct(
        private CrmDeliveryRepository $deliveries,
        private CrmMasker $masker,
        private Clock $clock,
    ) {}

    /**
     * @param list<string> $secrets
     */
    public function record(
        string $id,
        int $attempt,
        CrmConnection $connection,
        ?string $leadUuid,
        string $kind,
        bool $isTest,
        string $status,
        PostbackRequest $request,
        ?int $code,
        string $answer,
        string $error,
        ?CrmAnswer $read,
        int $durationMs,
        ?DateTimeImmutable $nextAttemptAt,
        array $secrets,
    ): CrmDelivery {
        $masked = $this->masker->request($request, $secrets);
        $delivery = new CrmDelivery(
            $id,
            $attempt,
            $connection->getId(),
            $connection->getOrganizationId(),
            $leadUuid,
            $kind,
            $isTest,
            $status,
            $masked->method,
            $masked->url,
            $masked->headers,
            mb_substr($masked->body, 0, 20000),
            $code,
            mb_substr($this->masker->text($answer, $secrets), 0, 2000),
            mb_substr($this->masker->text($error, $secrets), 0, 500),
            $read?->externalId ?? '',
            $read?->autologin ?? '',
            $durationMs,
            $nextAttemptAt,
            $this->clock->now(),
        );
        $this->deliveries->add($delivery);

        return $delivery;
    }
}
