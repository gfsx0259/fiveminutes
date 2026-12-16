<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Clock;
use App\Context\Team\Seat;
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
    public function present(Seat $seat): array
    {
        $accountId = $seat->getAccount()->getId();
        $kinds = $this->kinds($seat);
        $items = [];
        foreach ($this->notices->latest($accountId, $kinds, self::LIMIT) as $notice) {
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

        return ['items' => $items, 'unread' => $this->notices->unread($accountId, $kinds)->count()];
    }

    /**
     * @param list<string>|null $ids
     */
    public function read(Seat $seat, ?array $ids): void
    {
        $accountId = $seat->getAccount()->getId();
        $kinds = $this->kinds($seat);
        $pending = $ids === null
            ? $this->notices->unread($accountId, $kinds)
            : $this->notices->unreadIn($accountId, $kinds, $ids);
        foreach ($pending as $notice) {
            $notice->read($this->clock);
            $this->entityManager->persist($notice);
        }
        $this->entityManager->run();
    }

    /**
     * @return list<string>
     */
    private function kinds(Seat $seat): array
    {
        $kinds = [];
        foreach (NoticeKind::cases() as $kind) {
            if ($kind->isVisibleTo($seat)) {
                $kinds[] = $kind->value;
            }
        }

        return $kinds;
    }
}
