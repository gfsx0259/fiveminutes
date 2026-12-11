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
}
