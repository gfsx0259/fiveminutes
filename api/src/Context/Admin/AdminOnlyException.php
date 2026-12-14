<?php

declare(strict_types=1);

namespace App\Context\Admin;

use DomainException;

final class AdminOnlyException extends DomainException {}
