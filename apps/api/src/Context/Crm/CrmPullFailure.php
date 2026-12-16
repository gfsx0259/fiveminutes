<?php

declare(strict_types=1);

namespace App\Context\Crm;

use RuntimeException;

/**
 * The CRM did not give the list of leads: it answered with an error or with something that is not JSON.
 */
final class CrmPullFailure extends RuntimeException {}
