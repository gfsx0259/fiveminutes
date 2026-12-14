<?php

declare(strict_types=1);

namespace App\Api\Form;

use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class AdminStockRemoveForm extends AbstractInput
{
    public function __construct(
        #[Required]
        /** @var list<mixed> */
        public readonly array $lot_ids = [],
        #[Required]
        public readonly mixed $older_than_hours = null,
    ) {}

    /**
     * @return list<string>
     */
    public function lotIds(): array
    {
        $out = [];
        foreach ($this->lot_ids as $id) {
            if (is_string($id) && trim($id) !== '') {
                $out[] = trim($id);
            }
        }

        return $out;
    }

    public function olderThanHours(): int
    {
        if (is_int($this->older_than_hours)) {
            return $this->older_than_hours;
        }
        if (is_string($this->older_than_hours) && ctype_digit($this->older_than_hours)) {
            return (int) $this->older_than_hours;
        }
        if (is_float($this->older_than_hours) && floor($this->older_than_hours) === $this->older_than_hours) {
            return (int) $this->older_than_hours;
        }

        throw new \InvalidArgumentException('older_than_hours must be a whole number');
    }
}
