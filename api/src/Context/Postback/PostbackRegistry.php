<?php

declare(strict_types=1);

namespace App\Context\Postback;

use Cycle\ORM\ORMInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Postbacks kept in the memory of a worker. The table is small and every lead event asks for it,
 * so a worker reads it once per `ttl` seconds instead of once per message.
 * A change made in the dashboard reaches the workers within that time.
 */
final class PostbackRegistry
{
    /** @var array<string, Postback> */
    private array $all = [];
    private float $loadedAt = 0.0;

    public function __construct(
        private readonly PostbackRepository $postbacks,
        private readonly ORMInterface $orm,
        private readonly float $ttl = 10.0,
    ) {}

    public function find(string $id): ?Postback
    {
        $this->refresh();

        return $this->all[$id] ?? null;
    }

    /**
     * @return Collection<int, Postback>
     */
    public function active(string $organizationId, PostbackEvent $event): Collection
    {
        $this->refresh();

        return (new ArrayCollection(array_values($this->all)))->filter(
            static fn (Postback $postback): bool => $postback->isActive()
                && $postback->getOrganizationId() === $organizationId
                && $postback->getEvent() === $event,
        );
    }

    private function refresh(): void
    {
        $now = microtime(true);
        if ($now - $this->loadedAt < $this->ttl) {
            return;
        }
        // The ORM heap keeps the entities it has seen and would hand back stale ones.
        $this->orm->getHeap()->clean();
        $all = [];
        foreach ($this->postbacks->everything() as $postback) {
            $all[$postback->getId()] = $postback;
        }
        $this->all = $all;
        $this->loadedAt = $now;
    }
}
