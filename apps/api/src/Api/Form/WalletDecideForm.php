<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Wallet\PayoutWalletState;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class WalletDecideForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'State must be pending, verified or rejected', notPassedMessage: 'State must be pending, verified or rejected')]
        #[In(values: ['pending', 'verified', 'rejected'], message: 'State must be pending, verified or rejected')]
        public readonly string $state = '',
        #[Length(max: 500, greaterThanMaxMessage: 'Note must be 500 characters or fewer')]
        public readonly string $note = '',
    ) {}

    public function walletState(): PayoutWalletState
    {
        return PayoutWalletState::from($this->state);
    }
}
