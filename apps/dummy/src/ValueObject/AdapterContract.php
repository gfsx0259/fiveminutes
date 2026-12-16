<?php

declare(strict_types=1);

namespace App\ValueObject;

final readonly class AdapterContract
{
    /**
     * @param list<string> $requiredHeaders
     * @param list<string> $requiredFields
     * @param array<string, mixed>|list<mixed>|null $statusTemplate
     * @param list<string> $statusValues
     * @param array<string, mixed>|list<mixed>|null $ingestTemplate
     * @param array<string, mixed>|list<mixed>|null $ingestRejectTemplate
     * @param array<string, mixed>|list<mixed>|null $depositTemplate
     */
    public function __construct(
        public string $slug,
        public array $requiredHeaders,
        public array $requiredFields,
        public ?string $ingestPath = null,
        public ?string $statusPath = null,
        public ?array $statusTemplate = null,
        public array $statusValues = [],
        public ?array $ingestTemplate = null,
        public ?array $ingestRejectTemplate = null,
        public ?string $depositPath = null,
        public ?array $depositTemplate = null,
    ) {}
}
