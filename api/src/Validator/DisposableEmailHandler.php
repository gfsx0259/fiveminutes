<?php

declare(strict_types=1);

namespace App\Validator;

use Beeyev\DisposableEmailFilter\DisposableEmailDomains\DisposableEmailDomains;
use Beeyev\DisposableEmailFilter\DisposableEmailFilter;
use Yiisoft\Validator\Exception\UnexpectedRuleException;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\RuleHandlerInterface;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\ValidationContext;

final class DisposableEmailHandler implements RuleHandlerInterface
{
    private static ?DisposableEmailDomains $disposableEmailDomains = null;

    public function validate(mixed $value, RuleInterface $rule, ValidationContext $context): Result
    {
        if (!$rule instanceof DisposableEmail) {
            throw new UnexpectedRuleException(DisposableEmail::class, $rule);
        }

        $result = new Result();
        if (!is_string($value)) {
            return $result->addError($rule->getIncorrectInputMessage(), [
                'property' => $context->getTranslatedProperty(),
                'Property' => $context->getCapitalizedTranslatedProperty(),
                'type' => get_debug_type($value),
            ]);
        }

        $disposableEmailsService = self::$disposableEmailDomains ??= (new DisposableEmailFilter())->disposableEmailDomains();

        $emailDomain = explode('@', $value)[1] ?? null;

        if (!$emailDomain) {
            return $result->addError($rule->getIncorrectInputMessage());
        }
        if ($disposableEmailsService->isDisposableEmailDomain($emailDomain)) {
            return $result->addError($rule->getMessage());
        }

        return $result;
    }
}
