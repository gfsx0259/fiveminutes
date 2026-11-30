<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * One lead to push to one CRM connection. The request is rendered at send time from the lead and the connection as they are then.
 */
final readonly class CrmJob
{
    public function __construct(
        public string $id,
        public string $connectionId,
        public string $leadUuid,
        public float $dueAt,
    ) {}

    public function due(float $at): self
    {
        return new self($this->id, $this->connectionId, $this->leadUuid, $at);
    }
}
