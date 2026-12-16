<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * The request part of a push or pull schema: how the CRM is called.
 * Hydrated from the stored schema by the Yii hydrator, so a missing key keeps its default.
 */
final readonly class CrmRequest
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $body
     */
    public function __construct(
        public string $method = 'POST',
        public string $url = '',
        public string $encoding = 'json',
        public array $headers = [],
        public array $body = [],
    ) {}
}
