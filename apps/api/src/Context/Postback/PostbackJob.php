<?php

declare(strict_types=1);

namespace App\Context\Postback;

/**
 * One postback to send for one event. It carries the event snapshot, the request is rendered at send time.
 */
final readonly class PostbackJob
{
    /**
     * @param array<string, string> $values Macro values of the event
     */
    public function __construct(
        public string $id,
        public string $postbackId,
        public string $event,
        public ?string $leadUuid,
        public bool $isTest,
        public array $values,
        public float $dueAt,
    ) {}

    public function due(float $at): self
    {
        return new self($this->id, $this->postbackId, $this->event, $this->leadUuid, $this->isTest, $this->values, $at);
    }
}
