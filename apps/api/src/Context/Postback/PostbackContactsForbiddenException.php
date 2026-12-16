<?php

declare(strict_types=1);

namespace App\Context\Postback;

use DomainException;

final class PostbackContactsForbiddenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You need the right to see lead contacts to test a postback with a real lead');
    }
}
