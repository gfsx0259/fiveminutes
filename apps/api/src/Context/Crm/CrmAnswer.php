<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * What a CRM said about a pushed lead.
 */
final readonly class CrmAnswer
{
    public function __construct(
        public bool $accepted,
        public ?string $externalId,
        public ?string $autologin,
        public string $error,
    ) {}
}
