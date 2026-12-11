<?php

declare(strict_types=1);

namespace App\Context\Identity;

use Ory\Client\Api\FrontendApi;
use Ory\Client\ApiException;
use Ory\Client\Model\Session;

final readonly class KratosSessions
{
    /** Kratos answers whoami with 403 in one case: the session is alive and the second factor is not passed yet. */
    private const int CODE_AWAITED = 403;

    public function __construct(private FrontendApi $ory) {}

    public function read(string $cookie): Session
    {
        if (trim($cookie) === '') {
            throw new NoSessionException('No session');
        }

        try {
            // The HTTP client does not throw on 4xx, and the error object of the client loses the Kratos error id.
            // The status is the one thing that survives both ways.
            [$answer, $status] = $this->ory->toSessionWithHttpInfo('', $cookie);
        } catch (ApiException $exception) {
            if ($exception->getCode() === self::CODE_AWAITED) {
                throw new SecondFactorPendingException('No session');
            }
            if ($exception->getCode() === 401) {
                throw new NoSessionException('No session');
            }

            throw $exception;
        }

        if ($status === self::CODE_AWAITED) {
            throw new SecondFactorPendingException('No session');
        }

        if (!$answer instanceof Session || $answer->getActive() !== true || $this->isUnproven($answer)) {
            throw new NoSessionException('No session');
        }

        return $answer;
    }

    private function isUnproven(Session $session): bool
    {
        $addresses = $session->getIdentity()?->getVerifiableAddresses() ?? [];
        foreach ($addresses as $address) {
            if ($address->getVerified() === true) {
                return false;
            }
        }

        return $addresses !== [];
    }
}
