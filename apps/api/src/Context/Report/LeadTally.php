<?php

declare(strict_types=1);

namespace App\Context\Report;

final readonly class LeadTally
{
    private const array SOLD = ['sold', 'delivered', 'approved', 'rejected'];

    public function __construct(
        public string $key,
        public int $day,
        public string $orderId,
        public string $status,
        public int $count,
        public bool $deposit = false,
        public bool $rejected = false,
        public bool $delivered = false,
    ) {}

    public function isSold(): bool
    {
        return in_array($this->status, self::SOLD, true);
    }

    public function outcome(?string $model): string
    {
        if (!$this->isSold()) {
            return '';
        }
        if ($this->rejected || $this->status === 'rejected') {
            return 'rejected';
        }
        if ($this->deposit || $this->status === 'approved') {
            return 'approved';
        }
        if ($this->status === 'delivered' || ($model === 'cpl' && $this->delivered)) {
            return 'delivered';
        }

        return 'waiting';
    }
}
