<?php

declare(strict_types=1);

namespace App\Context\Postback;

use Doctrine\Common\Collections\Collection;

final readonly class PostbackView
{
    /**
     * @param Collection<int, Postback> $postbacks
     * @param Collection<int, PostbackDelivery> $deliveries
     * @param Collection<int, PostbackTally> $tally
     * @return list<array<string, mixed>>
     */
    public function list(Collection $postbacks, Collection $deliveries, Collection $tally): array
    {
        $rows = [];
        foreach ($postbacks as $postback) {
            $last = $deliveries->filter(static fn (PostbackDelivery $delivery): bool => $delivery->postbackId === $postback->getId())->first();
            $count = $tally->filter(static fn (PostbackTally $item): bool => $item->postbackId === $postback->getId())->first();
            $rows[] = $this->postback($postback) + [
                'sent' => $count instanceof PostbackTally ? $count->sent : 0,
                'failed' => $count instanceof PostbackTally ? $count->failed : 0,
                'last' => $last instanceof PostbackDelivery ? $this->delivery($last) : null,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function postback(Postback $postback): array
    {
        $headers = [];
        foreach ($postback->getHeaders() as $name => $value) {
            $headers[] = ['name' => (string) $name, 'value' => $value];
        }

        return [
            'id' => $postback->getId(),
            'name' => $postback->getName(),
            'event' => $postback->getEvent()->value,
            'method' => $postback->getMethod(),
            'url' => $postback->getUrl(),
            'headers' => $headers,
            'body' => $postback->getBody(),
            'filters' => $postback->getFilters(),
            'active' => $postback->isActive(),
            'createdAt' => $postback->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $postback->getUpdatedAt()->format(DATE_ATOM),
        ];
    }

    /**
     * A delivery that waits for a retry shows as pending, the dashboard has no separate word for it.
     *
     * @return array<string, mixed>
     */
    public function delivery(PostbackDelivery $delivery): array
    {
        $sent = $delivery->status === PostbackDelivery::SENT;

        return [
            'id' => $delivery->id,
            'postbackId' => $delivery->postbackId,
            'leadUuid' => $delivery->leadUuid,
            'event' => $delivery->event,
            'isTest' => $delivery->isTest,
            'status' => $delivery->status === PostbackDelivery::RETRY ? 'pending' : $delivery->status,
            'attempt' => $delivery->attempt,
            'nextAttemptAt' => ($delivery->nextAttemptAt ?? $delivery->createdAt)->format(DATE_ATOM),
            'method' => $delivery->method,
            'url' => $delivery->url,
            'headers' => $delivery->headers,
            'body' => $delivery->body,
            'responseCode' => $delivery->responseCode,
            'responseBody' => $delivery->responseBody,
            'error' => $delivery->error,
            'durationMs' => $delivery->durationMs,
            'createdAt' => $delivery->createdAt->format(DATE_ATOM),
            'sentAt' => $sent || $delivery->responseCode !== null || $delivery->error !== '' ? $delivery->createdAt->format(DATE_ATOM) : null,
        ];
    }

    /**
     * @return array{method: string, url: string, headers: array<string, string>, body: string}
     */
    public function request(PostbackRequest $request): array
    {
        return [
            'method' => $request->method,
            'url' => $request->url,
            'headers' => $request->headers,
            'body' => $request->body,
        ];
    }
}
