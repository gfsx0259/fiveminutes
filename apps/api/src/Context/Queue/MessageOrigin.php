<?php

declare(strict_types=1);

namespace App\Context\Queue;

use App\Context\Lead\LeadRepository;
use JsonException;
use Ramsey\Uuid\Validator\GenericValidator;
use Throwable;

final readonly class MessageOrigin
{
    private const array LEAD_FIELDS = ['uuid', 'lead_uuid', 'leadUuid'];
    private const array ORGANIZATION_FIELDS = ['organization_id', 'organizationId'];

    public function __construct(
        private LeadRepository $leads,
        private GenericValidator $uuids,
    ) {}

    /**
     * @return array{organizationId: ?string, leadUuid: ?string}
     */
    public function of(string $payload): array
    {
        try {
            $body = json_decode($payload, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $body = null;
        }
        $body = is_array($body) ? $body : [];
        $body = is_array($body['payload'] ?? null) ? $body['payload'] : $body;
        $leadUuid = $this->uuid($body, self::LEAD_FIELDS);

        return [
            'organizationId' => $this->uuid($body, self::ORGANIZATION_FIELDS) ?? $this->organizationOf($leadUuid),
            'leadUuid' => $leadUuid,
        ];
    }

    private function organizationOf(?string $leadUuid): ?string
    {
        if ($leadUuid === null) {
            return null;
        }
        try {
            return $this->leads->findByUuid($leadUuid)?->getOrganizationId();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param array<mixed, mixed> $body
     * @param list<string> $fields
     */
    private function uuid(array $body, array $fields): ?string
    {
        foreach ($fields as $field) {
            $value = $body[$field] ?? null;
            if (is_string($value) && $this->uuids->validate($value)) {
                return strtolower($value);
            }
        }

        return null;
    }
}
