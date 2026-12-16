<?php

declare(strict_types=1);

namespace App\Context\Queue;

use App\Infrastructure\Orm\Repository;
use Cycle\ORM\Select;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<FailedMessage>
 */
class FailedMessageRepository extends Repository
{
    public function lock(string $id): ?FailedMessage
    {
        $found = $this->select()->wherePK($id)->forUpdate()->fetchOne();

        return $found instanceof FailedMessage ? $found : null;
    }

    /**
     * @return Collection<int, FailedMessage>
     */
    public function waitingOf(string $organizationId): Collection
    {
        return new ArrayCollection(array_values($this->ofOrganization($organizationId)->where('resolvedAt', null)->fetchAll()));
    }

    /**
     * @return Collection<int, FailedMessage>
     */
    public function resolvedOf(string $organizationId, int $limit): Collection
    {
        return new ArrayCollection(array_values($this->ofOrganization($organizationId)->where('resolvedAt', '!=', null)->limit($limit)->fetchAll()));
    }

    /**
     * @return Collection<int, FailedMessage>
     */
    public function waiting(): Collection
    {
        return $this->ordered(['resolvedAt' => null]);
    }

    /**
     * @return Select<FailedMessage>
     */
    private function ofOrganization(string $organizationId): Select
    {
        return $this->select()
            ->where(static fn ($query) => $query->where('organizationId', $organizationId)->orWhere('organizationId', null))
            ->orderBy('createdAt', 'DESC');
    }
}
