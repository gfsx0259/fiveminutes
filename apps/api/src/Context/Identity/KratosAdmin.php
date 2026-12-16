<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Ory\Client\Api\IdentityApi;
use Ory\Client\ApiException;
use Ory\Client\Model\Identity;
use Ory\Client\Model\Session;
use Redis;

final readonly class KratosAdmin
{
    private const int CHUNK = 100;
    private const array SECOND_FACTORS = ['totp', 'lookup_secret'];

    private const string VERSION_KEY = 'rider:kratos-roster:version';
    private const int KEEP_SECONDS = 20;

    public function __construct(
        private IdentityApi $identities,
        private Redis $redis,
    ) {}

    /**
     * @param list<string> $identityIds
     * @return array<string, array{twoFactor: bool, lastSeenAt: int|null}>
     */
    public function roster(array $identityIds): array
    {
        $key = sprintf('rider:kratos-roster:%s:%s', (string) $this->redis->get(self::VERSION_KEY), sha1(implode(',', $identityIds)));
        $kept = $this->redis->get($key);
        if (is_string($kept)) {
            /** @var array<string, array{twoFactor: bool, lastSeenAt: int|null}> $facts */
            $facts = json_decode($kept, true, 512, JSON_THROW_ON_ERROR);

            return $facts;
        }
        $facts = $this->fetch($identityIds);
        $this->redis->setex($key, self::KEEP_SECONDS, json_encode($facts, JSON_THROW_ON_ERROR));

        return $facts;
    }

    /**
     * @param list<string> $identityIds
     * @return array<string, array{twoFactor: bool, lastSeenAt: int|null}>
     */
    private function fetch(array $identityIds): array
    {
        $facts = [];
        foreach (array_chunk(array_values(array_unique($identityIds)), self::CHUNK) as $chunk) {
            $found = $this->identities->listIdentities(ids: $chunk, includeCredential: ['totp']);
            foreach (is_array($found) ? $found : [] as $identity) {
                if ($identity instanceof Identity) {
                    $facts[(string) $identity->getId()] = ['twoFactor' => isset(($identity->getCredentials() ?? [])['totp']), 'lastSeenAt' => null];
                }
            }
        }
        if ($facts === []) {
            return $facts;
        }
        foreach ($this->identities->listSessions(expand: ['Identity']) as $session) {
            if (!$session instanceof Session) {
                continue;
            }
            $id = (string) $session->getIdentity()?->getId();
            $at = $session->getAuthenticatedAt()?->getTimestamp();
            if ($at !== null && isset($facts[$id]) && ($facts[$id]['lastSeenAt'] ?? 0) < $at) {
                $facts[$id]['lastSeenAt'] = $at * 1000;
            }
        }

        return $facts;
    }

    public function resetSecondFactor(string $identityId): void
    {
        $this->redis->incr(self::VERSION_KEY);
        foreach (self::SECOND_FACTORS as $type) {
            try {
                $this->identities->deleteIdentityCredentials($identityId, $type);
            } catch (ApiException $exception) {
                if ($exception->getCode() !== 404 && $exception->getCode() !== 400) {
                    throw $exception;
                }
            }
        }
    }

    public function remove(string $identityId): void
    {
        try {
            $this->identities->deleteIdentity($identityId);
        } catch (ApiException $exception) {
            if ($exception->getCode() !== 404) {
                throw $exception;
            }
        }
    }
}
