<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DateTimeImmutable;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class TaskSync
{
    private const string WAIT_FOR_OFFLINE = '-15 minutes';
    private const string QUIET_AFTER_DONE = '-24 hours';

    public function __construct(
        private SignalBook $signals,
        private DeskTaskRepository $tasks,
        private TaskTeam $team,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function run(string $organizationId): int
    {
        $now = $this->clock->now();
        $signals = [];
        foreach ($this->signals->of($organizationId) as $signal) {
            $signals[$signal->key()] = $signal;
        }
        $team = $this->team->of($organizationId);
        $open = $this->tasks->findOpen($organizationId);
        $load = [];
        $known = [];
        foreach ($open as $task) {
            $signal = $signals[$task->key()] ?? null;
            if ($signal === null) {
                $task->close(null, 'The reason is gone', $now);
                $this->entityManager->persist($task);
                continue;
            }
            $known[$task->key()] = true;
            $load[(string) $task->getAssigneeId()] = ($load[(string) $task->getAssigneeId()] ?? 0) + 1;
        }

        $created = 0;
        $quiet = $this->settledByPeople($organizationId, $now);
        foreach ($signals as $key => $signal) {
            if (isset($known[$key]) || isset($quiet[$key])) {
                continue;
            }
            $assignee = $this->team->pick($team, $signal->kind->role(), $signal->company?->managerId, $load);
            $this->entityManager->persist(new DeskTask($this->uuids->uuid4()->toString(), $organizationId, $signal, $assignee, $now));
            $load[(string) $assignee?->getId()] = ($load[(string) $assignee?->getId()] ?? 0) + 1;
            ++$created;
        }
        foreach ($open as $task) {
            $signal = $signals[$task->key()] ?? null;
            if ($signal !== null) {
                $task->describe($signal);
                $this->passOn($task, $signal, $team, $load, $now);
                $this->entityManager->persist($task);
            }
        }
        $this->entityManager->run();

        return $created;
    }

    /**
     * @param array<string, User> $team
     * @param array<string, int> $load
     */
    private function passOn(DeskTask $task, Signal $signal, array $team, array &$load, DateTimeImmutable $now): void
    {
        $holder = $team[(string) $task->getAssigneeId()] ?? null;
        $waits = $task->getStatus() === TaskStatus::New
            && $task->getAssignedAt() < $now->modify(self::WAIT_FOR_OFFLINE)
            && $holder?->isOnline($now) === false;
        if ($holder !== null && !$waits) {
            return;
        }
        $next = $this->team->pick($team, $signal->kind->role(), $signal->company?->managerId, $load);
        if ($next === null || $next->getId() === $holder?->getId() || ($holder !== null && !$next->isOnline($now))) {
            return;
        }
        $task->assign($next, $now);
        $load[$next->getId()] = ($load[$next->getId()] ?? 0) + 1;
    }

    /**
     * @return array<string, true>
     */
    private function settledByPeople(string $organizationId, DateTimeImmutable $now): array
    {
        $keys = [];
        foreach ($this->tasks->findDoneSince($organizationId, $now->modify(self::QUIET_AFTER_DONE)) as $task) {
            if ($task->getDoneBy() !== null) {
                $keys[$task->key()] = true;
            }
        }

        return $keys;
    }
}
