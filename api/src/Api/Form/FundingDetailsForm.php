<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;

#[FromBody]
final class FundingDetailsForm extends AbstractInput
{
    public function __construct(
        #[Length(max: 1000, greaterThanMaxMessage: 'Details must be 1000 characters or fewer')]
        public readonly string $usdt_trc20 = '',
        #[Length(max: 1000, greaterThanMaxMessage: 'Details must be 1000 characters or fewer')]
        public readonly string $usdt_erc20 = '',
        #[Length(max: 1000, greaterThanMaxMessage: 'Details must be 1000 characters or fewer')]
        public readonly string $wire = '',
    ) {}

    /**
     * @return array<string, string>
     */
    public function details(): array
    {
        return ['usdt_trc20' => $this->usdt_trc20, 'usdt_erc20' => $this->usdt_erc20, 'wire' => $this->wire];
    }
}
