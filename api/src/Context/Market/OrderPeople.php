<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\User\User;

final readonly class OrderPeople
{
    /**
     * @param array<string, User> $partners
     * @param array<string, string> $companies
     * @param array<string, string> $openers
     */
    public function __construct(
        private array $partners,
        private array $companies,
        private array $openers,
    ) {}

    /**
     * @return array{partnerId: string, partnerEmail: string, partnerCompany: string, openedBy: string}
     */
    public function of(Order $order): array
    {
        $partner = $this->partners[$order->getPartnerId()] ?? null;

        return [
            'partnerId' => $order->getPartnerId(),
            'partnerEmail' => $partner?->getEmail() ?? '',
            'partnerCompany' => $this->companies[$order->getPartnerId()] ?? '',
            'openedBy' => $this->openers[$order->getId()] ?? '',
        ];
    }

    public function label(string $partnerId): string
    {
        $company = $this->companies[$partnerId] ?? '';
        if ($company !== '') {
            return $company;
        }

        return $this->partners[$partnerId]?->getEmail() ?? '';
    }
}
