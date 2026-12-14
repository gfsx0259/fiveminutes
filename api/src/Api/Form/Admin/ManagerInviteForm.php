<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Each;
use Yiisoft\Validator\Rule\Email;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Required;
use Yiisoft\Validator\Rule\StringValue;

#[FromBody]
final class ManagerInviteForm extends AbstractInput
{
    public function __construct(
        #[Required(message: 'E-mail is required')]
        #[Email(message: 'E-mail is invalid')]
        public readonly string $email = '',
        #[Length(max: 255, greaterThanMaxMessage: 'The name must be 255 characters or fewer')]
        public readonly string $name = '',
        /** @var list<string> */
        #[Each([new StringValue()])]
        public readonly array $roles = [],
    ) {}
}
