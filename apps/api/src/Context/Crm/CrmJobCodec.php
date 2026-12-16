<?php

declare(strict_types=1);

namespace App\Context\Crm;

use InvalidArgumentException;

final readonly class CrmJobCodec
{
    public function encode(CrmJob $job): string
    {
        return json_encode([
            'id' => $job->id,
            'connection_id' => $job->connectionId,
            'lead_uuid' => $job->leadUuid,
            'due_at' => $job->dueAt,
        ], JSON_THROW_ON_ERROR);
    }

    public function decode(string $payload): CrmJob
    {
        $body = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($body)) {
            throw new InvalidArgumentException('CRM job is not an object');
        }
        $id = $body['id'] ?? null;
        $connectionId = $body['connection_id'] ?? null;
        $leadUuid = $body['lead_uuid'] ?? null;
        if (!is_string($id) || !is_string($connectionId) || !is_string($leadUuid)) {
            throw new InvalidArgumentException('CRM job misses id, connection or lead');
        }
        $dueAt = $body['due_at'] ?? 0;

        return new CrmJob($id, $connectionId, $leadUuid, is_int($dueAt) || is_float($dueAt) ? (float) $dueAt : 0.0);
    }
}
