<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Postback>
 */
class PostbackRepository extends Repository
{
    /**
     * @return Collection<int, Postback>
     */
    public function findForAccount(string $accountId): Collection
    {
        return $this->ordered(['accountId' => $accountId]);
    }

    /**
     * @return Collection<int, Postback>
     */
    public function everything(): Collection
    {
        return $this->collection();
    }

    public function findById(string $id): ?Postback
    {
        $found = $this->findByPK($id);

        return $found instanceof Postback ? $found : null;
    }
}
