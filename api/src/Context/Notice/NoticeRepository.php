<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Notice>
 */
class NoticeRepository extends Repository
{
    /**
     * @return Collection<int, Notice>
     */
    public function latest(string $accountId, int $limit): Collection
    {
        return $this->ordered(['accountId' => $accountId], $limit);
    }

    /**
     * @return Collection<int, Notice>
     */
    public function unread(string $accountId): Collection
    {
        return $this->collection(['accountId' => $accountId, 'readAt' => null]);
    }

    /**
     * @param list<string> $ids
     * @return Collection<int, Notice>
     */
    public function unreadIn(string $accountId, array $ids): Collection
    {
        return $this->collection(['accountId' => $accountId, 'readAt' => null, 'id' => ['in' => $ids]]);
    }

    public function latestOfKind(string $accountId, NoticeKind $kind): ?Notice
    {
        $found = $this->select()->where(['accountId' => $accountId, 'kind' => $kind->value])->orderBy('createdAt', 'DESC')->fetchOne();

        return $found instanceof Notice ? $found : null;
    }
}
