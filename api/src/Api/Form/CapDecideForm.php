<?php

declare(strict_types=1);

namespace App\Api\Form;

use App\Context\Market\OfferStatus;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CapDecideForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Status must be approved or rejected', notPassedMessage: 'Status must be approved or rejected')]
        #[In(values: ['approved', 'rejected'], message: 'Status must be approved or rejected')]
        public readonly string $status = '',
        #[Length(max: 500, greaterThanMaxMessage: 'Note must be 500 characters or fewer')]
        public readonly string $note = '',
        #[Integer(
            min: 1,
            incorrectInputMessage: 'Cap per day must be a positive whole number',
            notNumberMessage: 'Cap per day must be a positive whole number',
            lessThanMinMessage: 'Cap per day must be a positive whole number',
            skipOnEmpty: true,
        )]
        public readonly ?int $capPerDay = null,
    ) {}

    public function offerStatus(): OfferStatus
    {
        return $this->status === 'approved' ? OfferStatus::Approved : OfferStatus::Rejected;
    }
}
