<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * What one poll of a CRM found.
 */
final readonly class CrmPullResult
{
    public function __construct(
        public int $requests,
        public int $rows,
        public int $deposits,
        public int $approved,
        public string $error,
        public string $note = '',
    ) {}

    public function summary(): string
    {
        if ($this->note !== '') {
            return $this->note;
        }

        return sprintf(
            '%d request(s), %d row(s), %d deposit(s) found, %d lead(s) newly approved',
            $this->requests,
            $this->rows,
            $this->deposits,
            $this->approved,
        );
    }
}
