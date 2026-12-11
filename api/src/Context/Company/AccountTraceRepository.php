<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<AccountTrace>
 */
class AccountTraceRepository extends Repository
{
    /**
     * @return Collection<int, AccountTrace>
     */
    public function findByOrganization(string $organizationId): Collection
    {
        /** @var list<AccountTrace> $traces */
        $traces = array_values($this->select()->where(['organizationId' => $organizationId])->orderBy('lastSeenAt', 'DESC')->fetchAll());

        return new ArrayCollection($traces);
    }

    public function findTrace(string $accountId, string $kind, string $trace): ?AccountTrace
    {
        $found = $this->findOne(['accountId' => $accountId, 'kind' => $kind, 'trace' => $trace]);

        return $found instanceof AccountTrace ? $found : null;
    }

    /**
     * @return array<string, array{ips: list<string>, telegrams: list<string>}>
     */
    public function byAccount(string $organizationId): array
    {
        $grouped = [];
        foreach ($this->findByOrganization($organizationId) as $trace) {
            $grouped[$trace->getAccountId()] ??= ['ips' => [], 'telegrams' => []];
            $key = $trace->getKind() === AccountTrace::IP ? 'ips' : 'telegrams';
            $grouped[$trace->getAccountId()][$key][] = $trace->getTrace();
        }

        return $grouped;
    }
}
