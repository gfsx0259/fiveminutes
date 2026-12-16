<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromQuery;
use Yiisoft\Validator\Rule\Regex;

#[FromQuery]
final class RotationDaysForm extends AbstractInput
{
    public function __construct(
        #[Regex(pattern: '/^(\d{4}-\d{2}-\d{2})?$/', message: 'From must be a date')]
        public readonly string $from = '',
        #[Regex(pattern: '/^(\d{4}-\d{2}-\d{2})?$/', message: 'To must be a date')]
        public readonly string $to = '',
    ) {}

    /**
     * Inclusive service days. Empty query means the whole rotation.
     * A reversed pair is swapped.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function range(): array
    {
        $from = $this->from === '' ? null : $this->from;
        $to = $this->to === '' ? null : $this->to;
        if ($from !== null && $to !== null && $from > $to) {
            return [$to, $from];
        }

        return [$from, $to];
    }
}
