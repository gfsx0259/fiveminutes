<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Clock;
use DateTimeImmutable;

/**
 * Writes the outcome of every try to the delivery journal.
 */
final readonly class PostbackJournal
{
    public function __construct(
        private PostbackDeliveryRepository $deliveries,
        private Clock $clock,
    ) {}

    public function record(
        string $id,
        int $attempt,
        Postback $postback,
        ?string $leadUuid,
        bool $isTest,
        PostbackRequest $request,
        PostbackProbe $probe,
        string $status,
        ?DateTimeImmutable $nextAttemptAt,
    ): PostbackDelivery {
        $error = $probe->succeeded() ? '' : ($probe->error !== '' ? $probe->error : 'HTTP ' . $probe->code);
        $delivery = new PostbackDelivery(
            $id,
            $attempt,
            $postback->getId(),
            $postback->getOrganizationId(),
            $leadUuid,
            $postback->getEvent()->value,
            $isTest,
            $status,
            $request->method,
            $request->url,
            $request->headers,
            mb_substr($request->body, 0, 20000),
            $probe->code,
            mb_substr($probe->body, 0, 2000),
            mb_substr($error, 0, 500),
            $probe->durationMs,
            $nextAttemptAt,
            $this->clock->now(),
        );
        $this->deliveries->add($delivery);

        return $delivery;
    }
}
