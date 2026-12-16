<?php

declare(strict_types=1);

namespace App\Context\Crm;

/**
 * Opens what a connection stores: the values of the fields of its adapter, secrets unsealed.
 */
final readonly class CrmConnectionKit
{
    public function __construct(private CrmVault $vault) {}

    /**
     * Values of the fields as typed by the partner, secrets in plain text.
     *
     * @return array<string, string>
     */
    public function values(CrmAdapter $adapter, CrmConnection $connection): array
    {
        $values = [];
        foreach ($adapter->getFields() as $field) {
            $value = $connection->getValues()[$field['key']] ?? '';
            $values[$field['key']] = $field['secret'] && $value !== '' ? $this->vault->open($value) : $value;
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    public function secrets(CrmAdapter $adapter, CrmConnection $connection): array
    {
        $secrets = [];
        foreach ($adapter->getFields() as $field) {
            $value = $connection->getValues()[$field['key']] ?? '';
            if ($field['secret'] && $value !== '') {
                $secrets[] = $this->vault->open($value);
            }
        }

        return $secrets;
    }

    /**
     * @param array<string, string> $lead Values behind `lead.*`
     * @param array<string, string> $poll
     */
    public function context(CrmAdapter $adapter, CrmConnection $connection, array $lead, array $poll = []): CrmContext
    {
        return CrmContext::of($adapter->getFields(), $lead, $this->values($adapter, $connection), $poll);
    }
}
