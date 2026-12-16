<?php

declare(strict_types=1);

namespace App\Context\Lead;

use Redis;
use RedisException;
use RuntimeException;
use Throwable;

final readonly class LeadDuplicates
{
    private const int DAY_SECONDS = 86400;

    private const array NAMES = ['phone' => 'phone', 'email' => 'e-mail'];

    private string $script;

    public function __construct(
        private Redis $redis,
        private int $windowDays,
    ) {
        $script = file_get_contents(__DIR__ . '/claim_contacts.lua');
        if ($script === false || $script === '') {
            throw new RuntimeException('Contact claim script is missing');
        }
        $this->script = $script;
    }

    /**
     * @param callable(): void $action
     */
    public function admit(Lead $lead, callable $action): void
    {
        $keys = $this->keys($lead);
        $taken = $this->claim($keys, $lead->getUuid());
        if ($taken !== []) {
            throw new LeadRejectedException(array_map(
                fn (string $name): string => sprintf('A lead with this %s already came in within the last %d days', $name, $this->windowDays),
                array_intersect_key(self::NAMES, $taken),
            ));
        }
        try {
            $action();
        } catch (Throwable $exception) {
            $this->redis->del(array_values($keys));

            throw $exception;
        }
    }

    /**
     * @param array<string, string> $keys
     * @return array<string, string> keys that already belong to another lead, by field
     */
    private function claim(array $keys, string $uuid): array
    {
        if ($keys === []) {
            return [];
        }
        $taken = $this->redis->eval(
            $this->script,
            [...array_values($keys), $uuid, (string) ($this->windowDays * self::DAY_SECONDS)],
            count($keys),
        );
        if (!is_array($taken)) {
            $error = (string) $this->redis->getLastError();
            $this->redis->clearLastError();

            throw new RedisException('Redis eval failed: ' . $error);
        }
        $fields = array_keys($keys);

        return array_intersect_key($keys, array_flip(array_map(static fn (int $position): string => $fields[$position - 1], $taken)));
    }

    /**
     * @return array<string, string>
     */
    private function keys(Lead $lead): array
    {
        $contacts = array_filter([
            'phone' => (string) preg_replace('/\D+/', '', $lead->getPhone()),
            'email' => strtolower(trim($lead->getEmail())),
        ], static fn (string $contact): bool => $contact !== '');
        $keys = [];
        foreach ($contacts as $field => $contact) {
            $keys[$field] = sprintf('leads:id:%s:%s:%s:%s', $lead->getOrganizationId(), $lead->getVertical(), $field, hash('sha256', $contact));
        }

        return $keys;
    }
}
