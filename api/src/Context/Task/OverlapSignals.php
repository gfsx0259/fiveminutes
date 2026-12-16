<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Context\Company\CompanyCheckRepository;
use App\Context\Company\CompanyOverlap;
use App\Context\Company\CompanyOverlaps;
use App\Context\Organization\Organization;
use App\Context\User\AccountStatus;
use App\Context\User\UserRepository;

final readonly class OverlapSignals
{
    private const array NAMES = ['wallet' => 'a wallet', 'telegram' => 'a Telegram', 'ip' => 'an IP', 'domain' => 'an e-mail domain'];

    public function __construct(
        private CompanyOverlaps $overlaps,
        private CompanyCheckRepository $checks,
        private UserRepository $users,
    ) {}

    /**
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    public function of(Organization $organization, array $cards): array
    {
        $checked = [];
        foreach ($this->checks->findByOrganization($organization->getId()) as $check) {
            $checked[$check->getPairKey()] = true;
        }
        $accounts = [];
        foreach ($this->users->findByOrganization($organization->getId()) as $user) {
            $accounts[$user->getId()] = $user;
        }
        $pairs = [];
        foreach ($this->overlaps->of($organization) as $overlap) {
            if (isset($accounts[$overlap->firstId], $accounts[$overlap->secondId], $cards[$overlap->firstId], $cards[$overlap->secondId]) && !isset($checked[$overlap->pairKey()])) {
                $pairs[$overlap->pairKey()][] = $overlap;
            }
        }
        $signals = [];
        foreach ($pairs as $key => $overlaps) {
            $first = $accounts[$overlaps[0]->firstId];
            $second = $accounts[$overlaps[0]->secondId];
            $fresh = $first->getCreatedAt() > $second->getCreatedAt() ? $first : $second;
            $other = $fresh === $first ? $second : $first;
            $kinds = array_unique(array_map(static fn (CompanyOverlap $overlap): string => self::NAMES[$overlap->kind], $overlaps));
            $blocked = $first->getStatus() === AccountStatus::Blocked || $second->getStatus() === AccountStatus::Blocked;
            $signals[] = new Signal(
                TaskKind::Overlap,
                $key,
                $blocked,
                'Looks like another company',
                sprintf('Shares %s with %s%s', implode(' and ', $kinds), $blocked ? 'the blocked ' : '', $cards[$other->getId()]->name),
                '/approvals?tab=checks',
                $cards[$fresh->getId()],
            );
        }

        return $signals;
    }
}
