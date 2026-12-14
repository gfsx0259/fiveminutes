<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Ory\Client\Api\IdentityApi;
use Ory\Client\ApiException;
use Ory\Client\Model\Identity;

final readonly class KratosIdentities
{
    public function __construct(private IdentityApi $identities) {}

    public function hasVerifiedEmail(string $identityId, string $email): bool
    {
        if (trim($identityId) === '') {
            return false;
        }

        try {
            $identity = $this->identities->getIdentity($identityId);
        } catch (ApiException $exception) {
            if ($exception->getCode() === 404 || $exception->getCode() === 400) {
                return false;
            }

            throw $exception;
        }

        if (!$identity instanceof Identity) {
            return false;
        }

        $email = strtolower(trim($email));
        foreach ($identity->getVerifiableAddresses() ?? [] as $address) {
            if ($address->getVerified() === true && strtolower((string) $address->getValue()) === $email) {
                return true;
            }
        }

        return false;
    }
}
