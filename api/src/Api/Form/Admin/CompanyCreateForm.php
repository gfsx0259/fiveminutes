<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Email;
use Yiisoft\Validator\Rule\In;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class CompanyCreateForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'Choose partner or affiliate')]
        #[In(['partner', 'buyer'], message: 'Role must be partner or buyer')]
        public readonly string $role = '',
        #[Required(message: 'Company name is required')]
        #[Length(max: 255, greaterThanMaxMessage: 'The name must be 255 characters or fewer')]
        public readonly string $name = '',
        #[Required(message: 'E-mail is required')]
        #[Email(message: 'E-mail is invalid')]
        public readonly string $email = '',
        #[Length(max: 64, greaterThanMaxMessage: 'Telegram must be 64 characters or fewer')]
        public readonly string $telegram = '',
        public readonly string $manager = '',
        #[Length(max: 2000, greaterThanMaxMessage: 'The note must be 2000 characters or fewer')]
        public readonly string $note = '',
        #[In(['kyc', 'account'], message: 'Start must be kyc or account')]
        public readonly string $start = 'kyc',
    ) {}
}
