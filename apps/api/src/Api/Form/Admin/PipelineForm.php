<?php

declare(strict_types=1);

namespace App\Api\Form\Admin;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Each;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Nested;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class PipelineForm extends AbstractInput
{
    public function __construct(
        /** @var list<array{id: string, title: string, hint: string, stallDays: int}> */
        #[Each([new Nested([
            'id' => [new Required(message: 'Every stage needs an id'), new Regex('/^[a-z0-9_]{1,32}$/i', message: 'A stage id is up to 32 letters, digits or underscores')],
            'title' => [new Required(message: 'Every stage needs a title'), new Length(max: 40, greaterThanMaxMessage: 'A stage title is up to 40 characters')],
            'hint' => [new Length(max: 200, greaterThanMaxMessage: 'A stage hint is up to 200 characters', skipOnEmpty: true)],
            'stallDays' => [new Integer(min: 0, max: 365, lessThanMinMessage: 'Stall days cannot be negative', greaterThanMaxMessage: 'Stall days are up to 365')],
        ])])]
        public readonly array $stages = [],
    ) {}

    /**
     * @return list<array{id: string, title: string, hint: string, stallDays: int}>
     */
    public function stages(): array
    {
        return array_values(array_map(static fn (array $stage): array => [
            'id' => (string) $stage['id'],
            'title' => (string) $stage['title'],
            'hint' => (string) ($stage['hint'] ?? ''),
            'stallDays' => (int) $stage['stallDays'],
        ], $this->stages));
    }
}
