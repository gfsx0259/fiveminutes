<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Each;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\StringValue;

#[FromBody]
final class CompanyChangeForm extends AbstractInput
{
    public function __construct(
        #[Length(max: 255, greaterThanMaxMessage: 'The name must be 255 characters or fewer', skipOnEmpty: true)]
        public readonly ?string $name = null,
        #[Length(max: 64, greaterThanMaxMessage: 'Telegram must be 64 characters or fewer', skipOnEmpty: true)]
        public readonly ?string $telegram = null,
        public readonly ?string $manager = null,
        #[Length(max: 2000, greaterThanMaxMessage: 'The note must be 2000 characters or fewer', skipOnEmpty: true)]
        public readonly ?string $note = null,
        /** @var list<string>|null */
        #[Each([new StringValue()], skipOnEmpty: true)]
        public readonly ?array $geos = null,
        /** @var list<string>|null */
        #[Each([new StringValue()], skipOnEmpty: true)]
        public readonly ?array $verticals = null,
        public readonly float|string|null $markupPercent = 'keep',
        public readonly float|string|null $discountPercent = 'keep',
    ) {}
}
