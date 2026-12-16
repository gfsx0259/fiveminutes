<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Wallet\FundsDesk;
use App\Context\Wallet\FundsMethod;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class FundsWithdrawForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Amount is required')]
        #[Integer(
            min: FundsDesk::MIN_CENTS,
            max: FundsDesk::MAX_CENTS,
            incorrectInputMessage: 'Amount must be a whole number of cents',
            notNumberMessage: 'Amount must be a whole number of cents',
            lessThanMinMessage: 'Amount must be at least $1',
            greaterThanMaxMessage: 'Amount must be at most $1,000,000',
        )]
        public readonly int $amount_cents = 0,
        #[In(values: [FundsMethod::UsdtTrc20->value, FundsMethod::UsdtErc20->value, FundsMethod::Wire->value], message: 'Pick a payment method')]
        public readonly string $method = '',
        #[Required(message: 'Wallet address or bank details are required')]
        #[Length(max: 500, greaterThanMaxMessage: 'Payout details must be 500 characters or fewer')]
        public readonly string $destination = '',
        #[Length(max: 500, greaterThanMaxMessage: 'Comment must be 500 characters or fewer')]
        public readonly string $comment = '',
    ) {}

    public function method(): FundsMethod
    {
        return FundsMethod::from($this->method);
    }
}
