<?php

declare(strict_types=1);

namespace App\Context\Postback;

use InvalidArgumentException;

final readonly class PostbackJobCodec
{
    public function encode(PostbackJob $job): string
    {
        return json_encode([
            'id' => $job->id,
            'postback_id' => $job->postbackId,
            'event' => $job->event,
            'lead_uuid' => $job->leadUuid,
            'is_test' => $job->isTest,
            'values' => $job->values,
            'due_at' => $job->dueAt,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function decode(string $payload): PostbackJob
    {
        $body = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($body)) {
            throw new InvalidArgumentException('Postback job is not an object');
        }
        $id = $body['id'] ?? null;
        $postbackId = $body['postback_id'] ?? null;
        $event = $body['event'] ?? null;
        if (!is_string($id) || !is_string($postbackId) || !is_string($event)) {
            throw new InvalidArgumentException('Postback job misses id, postback or event');
        }
        $values = [];
        foreach (is_array($body['values'] ?? null) ? $body['values'] : [] as $key => $value) {
            $values[(string) $key] = is_scalar($value) ? (string) $value : '';
        }
        $leadUuid = $body['lead_uuid'] ?? null;
        $dueAt = $body['due_at'] ?? 0;

        return new PostbackJob(
            $id,
            $postbackId,
            $event,
            is_string($leadUuid) ? $leadUuid : null,
            ($body['is_test'] ?? false) === true,
            $values,
            is_int($dueAt) || is_float($dueAt) ? (float) $dueAt : 0.0,
        );
    }
}
