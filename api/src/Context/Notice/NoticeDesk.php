<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Clock;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;

final readonly class NoticeDesk
{
    private const int LIMIT = 50;

    public function __construct(
        private NoticeRepository $notices,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array{items: list<array<string, mixed>>, unread: int}
     */
    public function present(User $account): array
    {
        $items = [];
        foreach ($this->notices->latest($account->getId(), self::LIMIT) as $notice) {
            $read = $notice->getReadAt();
            $items[] = [
                'id' => $notice->getId(),
                'kind' => $notice->getKind(),
                'title' => $notice->getTitle(),
                'body' => $notice->getBody(),
                'path' => $notice->getPath(),
                'at' => $notice->getCreatedAt()->getTimestamp() * 1000,
                'readAt' => $read === null ? null : $read->getTimestamp() * 1000,
            ];
        }

        return ['items' => $items, 'unread' => $this->notices->unread($account->getId())->count()];
    }

    /**
     * @param list<string>|null $ids
     */
    public function read(User $account, ?array $ids): void
    {
        $pending = $ids === null
            ? $this->notices->unread($account->getId())
            : $this->notices->unreadIn($account->getId(), $ids);
        foreach ($pending as $notice) {
            $notice->read($this->clock);
            $this->entityManager->persist($notice);
        }
        $this->entityManager->run();
    }
}
