<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Wallet\FundsDesk;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;

#[FromBody]
final class FundsResolveForm extends AbstractInput
{
    public function __construct(
        #[Integer(
            min: FundsDesk::MIN_CENTS,
            max: FundsDesk::MAX_CENTS,
            incorrectInputMessage: 'Amount must be a whole number of cents',
            notNumberMessage: 'Amount must be a whole number of cents',
            lessThanMinMessage: 'Amount must be at least $1',
            greaterThanMaxMessage: 'Amount must be at most $1,000,000',
            skipOnEmpty: true,
        )]
        public readonly ?int $amount_cents = null,
        #[Length(max: 200, greaterThanMaxMessage: 'Reference must be 200 characters or fewer')]
        public readonly string $reference = '',
        #[Length(max: 500, greaterThanMaxMessage: 'Note must be 500 characters or fewer')]
        public readonly string $note = '',
    ) {}
}
