<?php

declare(strict_types=1);

namespace App\Api\Form;

use InvalidArgumentException;
use Yiisoft\Input\Http\AbstractInput;
use Yiisoft\Input\Http\Attribute\Data\FromBody;
use Yiisoft\Validator\Rule\Required;

#[FromBody]
final class AdminStockSaleForm extends AbstractInput
{
    public function __construct(
        #[Required]
        /** @var list<mixed> */
        public readonly array $lot_ids = [],
        /** False must not go through Required — Yii treats it as empty. */
        public readonly mixed $on_sale = null,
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

    public function onSale(): bool
    {
        if (is_bool($this->on_sale)) {
            return $this->on_sale;
        }
        if ($this->on_sale === 1 || $this->on_sale === '1' || $this->on_sale === 'true') {
            return true;
        }
        if ($this->on_sale === 0 || $this->on_sale === '0' || $this->on_sale === 'false') {
            return false;
        }

        throw new InvalidArgumentException('on_sale must be a boolean');
    }
}
