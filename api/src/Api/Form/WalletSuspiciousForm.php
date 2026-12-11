<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;

#[FromBody]
final class WalletSuspiciousForm extends AbstractInput
{
    public function __construct(
        public readonly bool $on = true,
    ) {}
}
