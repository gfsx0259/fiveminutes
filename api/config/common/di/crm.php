<?php

declare(strict_types=1);

use App\Context\Crm\CrmVault;

return [
    CrmVault::class => static fn (): CrmVault => new CrmVault((string) ($_ENV['RIDER_CRM_KEY'] ?? '')),
];
