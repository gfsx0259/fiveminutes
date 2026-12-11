<?php

declare(strict_types=1);

namespace App\Context\Admin;

use App\Clock;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class AdminJournal
{
    public const string SYSTEM = 'System';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * Persists without running the entity manager: the event is saved together with the change it describes.
     *
     * @param list<array{field: string, from: string, to: string}> $changes
     */
    public function record(
        User $actor,
        EventCategory $category,
        string $message,
        ?EventTarget $target = null,
        array $changes = [],
        ?string $asAccount = null,
        ?string $ip = null,
    ): void {
        $this->write($actor->getOrganizationId(), $actor->getEmail(), $actor->getRole()->value, $category, $message, $target, $changes, $asAccount, $ip);
    }

    /**
     * @param list<array{field: string, from: string, to: string}> $changes
     */
    public function system(string $organizationId, EventCategory $category, string $message, ?EventTarget $target = null, array $changes = []): void
    {
        $this->write($organizationId, self::SYSTEM, 'system', $category, $message, $target, $changes, null, null);
    }

    /**
     * @param list<array{field: string, from: string, to: string}> $changes
     */
    private function write(
        string $organizationId,
        string $actor,
        string $actorKind,
        EventCategory $category,
        string $message,
        ?EventTarget $target,
        array $changes,
        ?string $asAccount,
        ?string $ip,
    ): void {
        $this->entityManager->persist(new AdminEvent(
            $this->uuids->uuid4()->toString(),
            $organizationId,
            $actor,
            $actorKind,
            $asAccount,
            $category->value,
            mb_substr($message, 0, 500),
            $target?->kind,
            $target?->id,
            $target === null ? null : mb_substr($target->label, 0, 255),
            $changes,
            $ip,
            $this->clock->now(),
        ));
    }
}
