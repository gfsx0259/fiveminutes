<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<DeskTask>
 */
class DeskTaskRepository extends Repository
{
    public function findInOrganization(string $organizationId, string $id): ?DeskTask
    {
        $found = $this->findOne(['organizationId' => $organizationId, 'id' => $id]);

        return $found instanceof DeskTask ? $found : null;
    }

    /**
     * @return Collection<int, DeskTask>
     */
    public function findOpen(string $organizationId): Collection
    {
        /** @var list<DeskTask> $tasks */
        $tasks = array_values($this->select()
            ->where(['organizationId' => $organizationId])
            ->where('status', '!=', TaskStatus::Done->value)
            ->orderBy('createdAt')
            ->fetchAll());

        return new ArrayCollection($tasks);
    }

    /**
     * @return Collection<int, DeskTask>
     */
    public function findDoneSince(string $organizationId, DateTimeInterface $since): Collection
    {
        /** @var list<DeskTask> $tasks */
        $tasks = array_values($this->select()
            ->where(['organizationId' => $organizationId, 'status' => TaskStatus::Done->value])
            ->where('doneAt', '>=', $since)
            ->orderBy('doneAt', 'DESC')
            ->fetchAll());

        return new ArrayCollection($tasks);
    }
}
