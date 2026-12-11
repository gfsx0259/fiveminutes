<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use DomainException;

final class WalletNotApprovedException extends DomainException {}
