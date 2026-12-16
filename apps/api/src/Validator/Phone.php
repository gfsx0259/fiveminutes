<?php

declare(strict_types=1);

namespace App\Validator;

use Attribute;
use Yiisoft\Validator\Rule\Trait\SkipOnEmptyTrait;
use Yiisoft\Validator\RuleHandlerInterface;
use Yiisoft\Validator\RuleInterface;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final class Phone implements RuleInterface
{
    use SkipOnEmptyTrait;

    public function __construct(
        private readonly bool $requireMobile = false,
        private readonly string $message = 'Phone number is invalid.',
        private readonly string $incorrectInputMessage = '{Property} must be a string. {type} given.',
    ) {}

    public function isRequireMobile(): bool
    {
        return $this->requireMobile;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getIncorrectInputMessage(): string
    {
        return $this->incorrectInputMessage;
    }

    public function getHandler(): string|RuleHandlerInterface
    {
        return PhoneHandler::class;
    }
}
