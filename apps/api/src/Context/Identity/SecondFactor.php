<?php

declare(strict_types=1);

namespace App\Context\Identity;

use App\Context\Team\Seat;
use App\Context\User\UserRole;
use Ory\Client\Model\AuthenticatorAssuranceLevel;
use Ory\Client\Model\Session;

/**
 * A code from an authenticator app on top of the password.
 * An admin works only with it; a partner and a buyer turn it on when they want.
 */
final readonly class SecondFactor
{
    public function isPassed(Session $session): bool
    {
        return $session->getAuthenticatorAssuranceLevel() === AuthenticatorAssuranceLevel::AAL2;
    }

    /** The person who signed in decides, so an admin looking through a partner's eyes stays an admin. */
    public function isMandatoryFor(Seat $seat): bool
    {
        return ($seat->getImpersonator() ?? $seat->getAccount())->getRole() === UserRole::Admin;
    }

    public function isOwed(Session $session, Seat $seat): bool
    {
        return $this->isMandatoryFor($seat) && !$this->isPassed($session);
    }
}
