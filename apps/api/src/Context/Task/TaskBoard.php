<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Company\Millis;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;

final readonly class TaskBoard
{
    private const string DONE_SHOWN = '-7 days';

    public function __construct(
        private AdminGate $gate,
        private DeskTaskRepository $tasks,
        private TaskTeam $team,
        private Millis $millis,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array{tasks: list<array<string, mixed>>}
     */
    public function payload(User $admin): array
    {
        $this->gate->require($admin);
        $this->markSeen($admin);
        $organizationId = $admin->getOrganizationId();
        $team = $this->team->of($organizationId);
        $rows = [];
        foreach ([
            ...$this->tasks->findOpen($organizationId),
            ...$this->tasks->findDoneSince($organizationId, $this->clock->now()->modify(self::DONE_SHOWN)),
        ] as $task) {
            $mine = $task->getAssigneeId() === $admin->getId();
            if ($mine || $this->team->isHeadOf($team, $admin, $task->getAssigneeId())) {
                $rows[] = $this->row($task, $mine, $team[(string) $task->getAssigneeId()] ?? null);
            }
        }

        return ['tasks' => $rows];
    }

    private function markSeen(User $admin): void
    {
        if ($admin->seen($this->clock->now())) {
            $this->entityManager->persist($admin);
            $this->entityManager->run();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(DeskTask $task, bool $mine, ?User $assignee): array
    {
        return [
            'id' => $task->getId(),
            'kind' => $task->getKind()->value,
            'role' => $task->getKind()->role()->value,
            'status' => $task->getStatus()->value,
            'severity' => $task->getSeverity(),
            'title' => $task->getTitle(),
            'detail' => $task->getDetail(),
            'path' => $task->getPath(),
            'accountId' => $task->getAccountRef(),
            'accountLabel' => $task->getAccountLabel(),
            'mine' => $mine,
            'assignee' => $assignee?->getEmail() ?? '',
            'createdAt' => $this->millis->of($task->getCreatedAt()),
            'assignedAt' => $this->millis->of($task->getAssignedAt()),
            'takenAt' => $task->getTakenAt() === null ? null : $this->millis->of($task->getTakenAt()),
            'doneAt' => $task->getDoneAt() === null ? null : $this->millis->of($task->getDoneAt()),
            'doneBy' => $task->getDoneBy(),
            'note' => $task->getNote(),
        ];
    }
}
