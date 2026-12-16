<?php

declare(strict_types=1);

namespace App\Context\Wallet;

enum FundsMethod: string
{
    case UsdtTrc20 = 'usdt_trc20';
    case UsdtErc20 = 'usdt_erc20';
    case Wire = 'wire';

    public function label(): string
    {
        return match ($this) {
            self::UsdtTrc20 => 'USDT (TRC20)',
            self::UsdtErc20 => 'USDT (ERC20)',
            self::Wire => 'Bank wire',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
