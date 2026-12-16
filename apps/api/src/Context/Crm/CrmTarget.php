<?php

declare(strict_types=1);

namespace App\Context\Crm;

enum CrmTarget
{
    /** The text is encoded later, with the body. */
    case Plain;
    case Url;
    case Header;
}
