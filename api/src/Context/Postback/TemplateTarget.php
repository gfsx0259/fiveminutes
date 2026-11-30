<?php

declare(strict_types=1);

namespace App\Context\Postback;

enum TemplateTarget
{
    case Url;
    case Json;
    case Plain;
}
