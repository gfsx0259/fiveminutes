<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use Cycle\Database\DatabaseProviderInterface;
use Cycle\ORM\ORMInterface;
use Cycle\ORM\RepositoryInterface;

final readonly class WalletLock
{
    public function __construct(
        private DatabaseProviderInterface $db,
        private ORMInterface $orm,
    ) {}

    /**
     * @template T
     * @param list<string> $holders ids of the accounts and organizations whose balances change
     * @param callable(): T $action
     * @return T
     */
    public function hold(array $holders, callable $action): mixed
    {
        $keys = array_values(array_unique(array_map(static fn (string $id): string => 'wallet:' . $id, $holders)));
        sort($keys);
        $database = $this->db->database();
        $taken = [];
        try {
            foreach ($keys as $key) {
                $database->execute('SELECT pg_advisory_lock(hashtext(?))', [$key]);
                $taken[] = $key;
            }

            return $action();
        } finally {
            foreach (array_reverse($taken) as $key) {
                $database->execute('SELECT pg_advisory_unlock(hashtext(?))', [$key]);
            }
        }
    }

    /**
     * @template TEntity of object
     * @param RepositoryInterface<TEntity> $repository
     * @return TEntity|null
     */
    public function fresh(RepositoryInterface $repository, string $id): ?object
    {
        $cached = $repository->findByPK($id);
        if ($cached !== null) {
            $this->orm->getHeap()->detach($cached);
        }

        return $repository->findByPK($id);
    }
}
