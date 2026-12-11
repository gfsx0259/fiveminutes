<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Length;

#[FromBody]
final class OfferRejectForm extends AbstractInput
{
    public function __construct(
        #[Length(max: 500, greaterThanMaxMessage: 'Note must be 500 characters or fewer')]
        public readonly string $note = '',
    ) {}
}
