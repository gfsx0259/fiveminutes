<?php

declare(strict_types=1);

namespace App\Context\Market;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Presence of a row means the lot is hidden from partner stock.
 */
#[Entity(repository: StockHiddenLotRepository::class, table: 'stock_hidden_lots')]
class StockHiddenLot
{
    #[Column(type: 'string')]
    private readonly string $country;

    #[Column(type: 'string')]
    private readonly string $vertical;

    #[Column(type: 'string', name: 'payment_model')]
    private readonly string $paymentModel;

    #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
    private DateTimeInterface $updatedAt;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'buyer_id')]
        private readonly string $buyerId,
        string $country,
        string $vertical,
        string $paymentModel,
        DateTimeInterface $updatedAt,
    ) {
        $country = strtoupper(trim($country));
        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            throw new InvalidArgumentException('Country must be an ISO code, like DE');
        }
        $vertical = strtolower(trim($vertical));
        if ($vertical === '' || strlen($vertical) > 64) {
            throw new InvalidArgumentException('Vertical is required');
        }
        $paymentModel = strtolower(trim($paymentModel));
        if ($paymentModel === '' || strlen($paymentModel) > 16) {
            throw new InvalidArgumentException('Payment model is required');
        }
        $this->country = $country;
        $this->vertical = $vertical;
        $this->paymentModel = $paymentModel;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getBuyerId(): string
    {
        return $this->buyerId;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getVertical(): string
    {
        return $this->vertical;
    }

    public function getPaymentModel(): string
    {
        return $this->paymentModel;
    }

    public function lotKey(): string
    {
        return StockLotKey::of($this->buyerId, $this->country, $this->vertical, $this->paymentModel);
    }
}
