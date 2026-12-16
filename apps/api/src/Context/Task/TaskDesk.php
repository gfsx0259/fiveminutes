<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminOnlyException;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;

final readonly class TaskDesk
{
    private const int MIN_NOTE = 3;

    public function __construct(
        private AdminGate $gate,
        private DeskTaskRepository $tasks,
        private TaskTeam $team,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function take(User $admin, string $id): void
    {
        $task = $this->task($admin, $id);
        if ($task->getAssigneeId() !== $admin->getId()) {
            throw new AdminOnlyException('The task belongs to another manager. Hand it over first');
        }
        $task->take($this->clock->now());
        $this->entityManager->persist($task);
        $this->entityManager->run();
    }

    public function finish(User $admin, string $id, string $note): void
    {
        $task = $this->task($admin, $id);
        $note = trim($note);
        if (mb_strlen($note) < self::MIN_NOTE) {
            throw new InvalidArgumentException('Write what was done');
        }
        $task->finish($admin->getEmail(), $note, $this->clock->now());
        $this->record($admin, $task, 'Finished the task "' . $task->getTitle() . '": ' . $note);
    }

    public function handOver(User $admin, string $id, string $managerId): void
    {
        $task = $this->task($admin, $id);
        $next = $this->team->of($admin->getOrganizationId())[strtolower(trim($managerId))] ?? throw new InvalidArgumentException('Pick a manager from the list');
        if (!in_array($task->getKind()->role(), $next->adminRoles(), true)) {
            throw new InvalidArgumentException(sprintf('%s has no %s role', $next->getEmail(), ucfirst($task->getKind()->role()->value)));
        }
        if ($next->getId() === $task->getAssigneeId()) {
            throw new InvalidArgumentException('This manager already has the task');
        }
        $task->assign($next, $this->clock->now());
        $this->record($admin, $task, 'Handed the task "' . $task->getTitle() . '" over to ' . $next->getEmail());
    }

    private function task(User $admin, string $id): DeskTask
    {
        $this->gate->require($admin);
        $task = $this->tasks->findInOrganization($admin->getOrganizationId(), strtolower(trim($id))) ?? throw new TaskMissingException();
        $own = $task->getAssigneeId() === $admin->getId();
        if (!$own && !$this->team->isHeadOf($this->team->of($admin->getOrganizationId()), $admin, $task->getAssigneeId())) {
            throw new TaskMissingException();
        }

        return $task;
    }

    private function record(User $admin, DeskTask $task, string $message): void
    {
        $this->entityManager->persist($task);
        $this->journal->record(
            $admin,
            EventCategory::Accounts,
            $message,
            $task->getAccountRef() === null ? null : new EventTarget('account', $task->getAccountRef(), $task->getAccountLabel()),
        );
        $this->entityManager->run();
    }
}
