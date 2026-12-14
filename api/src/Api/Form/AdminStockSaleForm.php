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
        /**
         * Must be ?bool, not mixed: yiisoft/hydrator drops bool into mixed as null.
         * Do not put Required on false — Yii treats false as empty.
         */
        public readonly ?bool $on_sale = null,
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
        if ($this->on_sale === null) {
            throw new InvalidArgumentException('on_sale must be a boolean');
        }

        return $this->on_sale;
    }
}
