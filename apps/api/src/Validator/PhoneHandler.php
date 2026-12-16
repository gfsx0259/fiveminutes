<?php

declare(strict_types=1);

namespace App\Validator;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use Yiisoft\Validator\Exception\UnexpectedRuleException;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\RuleHandlerInterface;
use Yiisoft\Validator\RuleInterface;
use Yiisoft\Validator\ValidationContext;

final class PhoneHandler implements RuleHandlerInterface
{
    private static ?PhoneNumberUtil $util = null;

    public function validate(mixed $value, RuleInterface $rule, ValidationContext $context): Result
    {
        if (!$rule instanceof Phone) {
            throw new UnexpectedRuleException(Phone::class, $rule);
        }

        $result = new Result();
        if (!is_string($value)) {
            return $result->addError($rule->getIncorrectInputMessage(), [
                'property' => $context->getTranslatedProperty(),
                'Property' => $context->getCapitalizedTranslatedProperty(),
                'type' => get_debug_type($value),
            ]);
        }

        $util = self::$util ??= PhoneNumberUtil::getInstance();

        try {
            $phoneNumber = $util->parse($value);

            if (!$util->isValidNumber($phoneNumber)) {
                return $result->addError($rule->getMessage());
            }

            if ($rule->isRequireMobile()) {
                $type = $util->getNumberType($phoneNumber);
                $mobileTypes = [
                    PhoneNumberType::MOBILE,
                    PhoneNumberType::FIXED_LINE_OR_MOBILE,
                ];
                if (!in_array($type, $mobileTypes, true)) {
                    $result->addError('Only mobile phone numbers are accepted');
                    return $result;
                }
            }
        } catch (NumberParseException) {
            $result->addError($rule->getMessage());
        }

        return $result;
    }
}
