<?php

declare(strict_types=1);

namespace App\Context\Identity;

/**
 * The password is accepted and the code from the authenticator app is still awaited.
 * For every caller this is no session; the cabinet uses the difference to send the person to the code step.
 */
final class SecondFactorPendingException extends NoSessionException
{
}
