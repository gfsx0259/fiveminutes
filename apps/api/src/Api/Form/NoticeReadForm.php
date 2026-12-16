<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Each;
use Yiisoft\Validator\Rule\Regex;

#[FromBody]
final class NoticeReadForm extends AbstractInput
{
    /**
     * @param list<string>|null $ids
     */
    public function __construct(
        #[Each([new Regex(pattern: '/^[0-9a-f-]{36}$/i', message: 'Notification id is not valid')], skipOnEmpty: true)]
        public readonly ?array $ids = null,
    ) {}

    /**
     * @return list<string>|null
     */
    public function ids(): ?array
    {
        return $this->ids === null ? null : array_values($this->ids);
    }
}
