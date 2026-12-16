<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Organization\Organization;
use App\Context\Wallet\PayoutWalletRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final readonly class CompanyOverlaps
{
    private const array PUBLIC_DOMAINS = [
        'gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'yahoo.com', 'icloud.com',
        'proton.me', 'protonmail.com', 'mail.ru', 'yandex.ru', 'gmx.com',
    ];

    public function __construct(
        private CompanyRepository $companies,
        private CompanyLookup $lookup,
        private AccountTraceRepository $traces,
        private PayoutWalletRepository $wallets,
    ) {}

    /**
     * @return Collection<int, CompanyOverlap>
     */
    public function of(Organization $organization): Collection
    {
        $holders = [];
        $traces = $this->traces->byAccount($organization->getId());
        foreach ($this->companies->findByOrganization($organization->getId()) as $company) {
            $id = $this->lookup->frontId($company);
            $trace = $traces[$id] ?? ['ips' => [], 'telegrams' => []];
            $telegram = $company->getTelegram() !== '' ? $company->getTelegram() : ($trace['telegrams'][0] ?? '');
            $domain = strtolower((string) substr((string) strrchr($company->getEmail(), '@'), 1));
            if ($telegram !== '') {
                $holders['telegram'][$telegram][$id] = true;
            }
            foreach ($trace['ips'] as $ip) {
                $holders['ip'][$ip][$id] = true;
            }
            if ($domain !== '' && $domain !== $organization->getApex() && !in_array($domain, self::PUBLIC_DOMAINS, true)) {
                $holders['domain'][$domain][$id] = true;
            }
        }
        foreach ($this->wallets->findByOrganization($organization->getId()) as $wallet) {
            $holders['wallet'][$wallet->getAddress()][$wallet->getAccountId()] = true;
        }

        $overlaps = [];
        foreach ($holders as $kind => $values) {
            foreach ($values as $value => $ids) {
                array_push($overlaps, ...$this->pairs($kind, (string) $value, array_map(strval(...), array_keys($ids))));
            }
        }

        return new ArrayCollection($overlaps);
    }

    /**
     * @param list<string> $ids
     * @return list<CompanyOverlap>
     */
    private function pairs(string $kind, string $value, array $ids): array
    {
        $pairs = [];
        foreach ($ids as $index => $first) {
            foreach (array_slice($ids, $index + 1) as $second) {
                $pairs[] = new CompanyOverlap($kind, $value, $first, $second);
            }
        }

        return $pairs;
    }
}
