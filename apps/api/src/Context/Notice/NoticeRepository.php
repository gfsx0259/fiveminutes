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
     * @param list<string> $kinds
     * @return Collection<int, Notice>
     */
    public function latest(string $accountId, array $kinds, int $limit): Collection
    {
        return $this->ordered(['accountId' => $accountId, 'kind' => ['in' => $kinds]], $limit);
    }

    /**
     * @param list<string> $kinds
     * @return Collection<int, Notice>
     */
    public function unread(string $accountId, array $kinds): Collection
    {
        return $this->collection(['accountId' => $accountId, 'kind' => ['in' => $kinds], 'readAt' => null]);
    }

    /**
     * @param list<string> $kinds
     * @param list<string> $ids
     * @return Collection<int, Notice>
     */
    public function unreadIn(string $accountId, array $kinds, array $ids): Collection
    {
        return $this->collection(['accountId' => $accountId, 'kind' => ['in' => $kinds], 'readAt' => null, 'id' => ['in' => $ids]]);
    }

    public function latestOfKind(string $accountId, NoticeKind $kind): ?Notice
    {
        $found = $this->select()->where(['accountId' => $accountId, 'kind' => $kind->value])->orderBy('createdAt', 'DESC')->fetchOne();

        return $found instanceof Notice ? $found : null;
    }
}
