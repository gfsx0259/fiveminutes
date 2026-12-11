<?php

declare(strict_types=1);

namespace App\Context\Queue;

use App\Infrastructure\Orm\Repository;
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
    public function latestOf(string $organizationId, int $limit): Collection
    {
        /** @var list<FailedMessage> $messages */
        $messages = array_values($this->select()
            ->where(static fn ($query) => $query->where('organizationId', $organizationId)->orWhere('organizationId', null))
            ->orderBy('createdAt', 'DESC')
            ->limit($limit)
            ->fetchAll());

        return new ArrayCollection($messages);
    }

    /**
     * @return Collection<int, FailedMessage>
     */
    public function waiting(): Collection
    {
        return $this->ordered(['resolvedAt' => null]);
    }
}
