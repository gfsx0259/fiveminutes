<?php

declare(strict_types=1);

namespace App\Context\Task;

final readonly class Signal
{
    public function __construct(
        public TaskKind $kind,
        public string $subject,
        public bool $urgent,
        public string $title,
        public string $detail,
        public string $path,
        public ?SignalCompany $company = null,
    ) {}

    public function key(): string
    {
        return $this->kind->value . ':' . $this->subject;
    }
}
