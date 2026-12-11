<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use DomainException;

final class PayoutWalletMissingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Wallet was not found');
    }
}
