<?php

declare(strict_types=1);

namespace App\Context\Lead;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class LeadEventCodec
{
    public function encode(LeadEvent $event): string
    {
        return json_encode([
            'name' => $event->name,
            'organization_id' => $event->organizationId,
            'participants' => $event->participants,
            'lead_uuid' => $event->leadUuid,
            'is_test' => $event->isTest,
            'at' => $event->at->format(DATE_ATOM),
            'data' => $event->data,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function decode(string $payload): LeadEvent
    {
        $body = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($body)) {
            throw new InvalidArgumentException('Lead event is not an object');
        }
        $name = $body['name'] ?? null;
        $organizationId = $body['organization_id'] ?? null;
        $at = $body['at'] ?? null;
        if (!is_string($name) || !is_string($organizationId) || !is_string($at)) {
            throw new InvalidArgumentException('Lead event misses name, organization or time');
        }
        $leadUuid = $body['lead_uuid'] ?? null;
        $participants = is_array($body['participants'] ?? null) ? array_values(array_filter($body['participants'], is_string(...))) : [];
        $data = [];
        foreach (is_array($body['data'] ?? null) ? $body['data'] : [] as $key => $value) {
            $data[(string) $key] = is_scalar($value) ? (string) $value : '';
        }

        return new LeadEvent(
            $name,
            $organizationId,
            $participants,
            is_string($leadUuid) ? $leadUuid : null,
            ($body['is_test'] ?? false) === true,
            new DateTimeImmutable($at),
            $data,
        );
    }
}
