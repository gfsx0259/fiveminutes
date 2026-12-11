<?php

declare(strict_types=1);

namespace App\Api\Form;

use DateTimeZone;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\ValidationContext;

#[FromBody]
#[Callback(method: 'knownZone', skipOnEmpty: false)]
final class ProfileForm extends AbstractInput
{
    /**
     * @param array<string, mixed> $mail
     */
    public function __construct(
        #[Length(max: 120, greaterThanMaxMessage: 'Name must be 120 characters or fewer')]
        public readonly string $name = '',
        public readonly string $timezone = 'UTC',
        public readonly array $mail = [],
    ) {}

    public function knownZone(mixed $value, Callback $rule, ValidationContext $context): Result
    {
        $result = new Result();
        if (!in_array($this->timezone, DateTimeZone::listIdentifiers(), true)) {
            $result->addError('Choose a time zone from the list', valuePath: ['timezone']);
        }

        return $result;
    }

    /**
     * @return array<string, bool>
     */
    public function mail(): array
    {
        $choice = [];
        foreach ($this->mail as $topic => $on) {
            $choice[(string) $topic] = $on === true;
        }

        return $choice;
    }
}
