<?php

declare(strict_types=1);

namespace App\Context\Admin;

use App\Infrastructure\Orm\Repository;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<AdminEvent>
 */
class AdminEventRepository extends Repository
{
    /**
     * @return Collection<int, AdminEvent>
     */
    public function since(string $organizationId, DateTimeInterface $from, int $limit): Collection
    {
        /** @var list<AdminEvent> $events */
        $events = array_values($this->select()
            ->where(['organizationId' => $organizationId])
            ->where('createdAt', '>=', $from)
            ->orderBy('createdAt', 'DESC')
            ->limit($limit)
            ->fetchAll());

        return new ArrayCollection($events);
    }
}
