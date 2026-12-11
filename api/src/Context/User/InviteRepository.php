<?php

declare(strict_types=1);

namespace App\Context\User;

use App\Infrastructure\Orm\Repository;
use Doctrine\Common\Collections\Collection;

/**
 * @extends Repository<Invite>
 */
class InviteRepository extends Repository
{
    public function findByEmail(string $email): ?Invite
    {
        $found = $this->findOne(['email' => strtolower(trim($email))]);

        return $found instanceof Invite ? $found : null;
    }

    public function findActiveByEmail(string $email): ?Invite
    {
        $invite = $this->findByEmail($email);

        return $invite !== null && $invite->isActive() ? $invite : null;
    }

    public function findInOrganization(string $organizationId, string $id): ?Invite
    {
        $found = $this->findOne(['organizationId' => $organizationId, 'id' => $id]);

        return $found instanceof Invite ? $found : null;
    }

    /**
     * @return Collection<int, Invite>
     */
    public function findActiveByOrganization(string $organizationId): Collection
    {
        return $this->collection(['organizationId' => $organizationId, 'active' => true]);
    }
}
