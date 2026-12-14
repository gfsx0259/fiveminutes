<?php

declare(strict_types=1);

namespace App\Context\Market;

use InvalidArgumentException;

/**
 * Lot grain: buyer × country × vertical × traffic_source.
 */
final readonly class StockLotKey
{
    public string $buyerId;
    public string $country;
    public string $vertical;
    public string $trafficSource;

    public function __construct(
        string $buyerId,
        string $country,
        string $vertical,
        string $trafficSource,
    ) {
        $this->buyerId = trim($buyerId);
        $this->country = strtoupper(trim($country));
        $this->vertical = strtolower(trim($vertical));
        $this->trafficSource = strtolower(trim($trafficSource));
        if ($this->buyerId === '' || $this->country === '' || $this->vertical === '' || $this->trafficSource === '') {
            throw new InvalidArgumentException('Stock lot key is incomplete');
        }
    }

    public static function of(string $buyerId, string $country, string $vertical, string $trafficSource): string
    {
        return (new self($buyerId, $country, $vertical, $trafficSource))->toString();
    }

    public static function parse(string $lotId): self
    {
        $parts = explode(':', strtolower(trim($lotId)), 4);
        if (count($parts) !== 4) {
            throw new InvalidArgumentException('Stock lot id must be buyer:country:vertical:traffic');
        }

        return new self($parts[0], $parts[1], $parts[2], $parts[3]);
    }

    public function toString(): string
    {
        return strtolower($this->buyerId . ':' . $this->country . ':' . $this->vertical . ':' . $this->trafficSource);
    }
}
