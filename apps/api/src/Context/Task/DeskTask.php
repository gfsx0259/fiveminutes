<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Context\User\User;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use DomainException;

#[Entity(repository: DeskTaskRepository::class, table: 'desk_tasks')]
class DeskTask
{
    public const string URGENT = 'danger';
    public const string ORDINARY = 'warning';

    #[Column(type: 'string')]
    private readonly string $kind;

    #[Column(type: 'string')]
    private readonly string $subject;

    #[Column(type: 'uuid', name: 'account_ref', nullable: true)]
    private ?string $accountRef;

    #[Column(type: 'string', name: 'account_label')]
    private string $accountLabel;

    #[Column(type: 'string')]
    private string $severity;

    #[Column(type: 'string')]
    private string $title;

    #[Column(type: 'string')]
    private string $detail;

    #[Column(type: 'string')]
    private string $path;

    #[Column(type: 'string')]
    private string $status = TaskStatus::New->value;

    #[Column(type: 'uuid', name: 'assignee_id', nullable: true)]
    private ?string $assigneeId;

    #[Column(type: 'datetime', name: 'assigned_at', typecast: 'datetime')]
    private DateTimeInterface $assignedAt;

    #[Column(type: 'datetime', name: 'taken_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $takenAt = null;

    #[Column(type: 'datetime', name: 'done_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $doneAt = null;

    #[Column(type: 'string', name: 'done_by', nullable: true)]
    private ?string $doneBy = null;

    #[Column(type: 'string')]
    private string $note = '';

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        Signal $signal,
        ?User $assignee,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {
        $this->kind = $signal->kind->value;
        $this->subject = $signal->subject;
        $this->describe($signal);
        $this->assigneeId = $assignee?->getId();
        $this->assignedAt = $createdAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getKind(): TaskKind
    {
        return TaskKind::from($this->kind);
    }

    public function key(): string
    {
        return $this->kind . ':' . $this->subject;
    }

    public function getAccountRef(): ?string
    {
        return $this->accountRef;
    }

    public function getAccountLabel(): string
    {
        return $this->accountLabel;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDetail(): string
    {
        return $this->detail;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getStatus(): TaskStatus
    {
        return TaskStatus::from($this->status);
    }

    public function getAssigneeId(): ?string
    {
        return $this->assigneeId;
    }

    public function getAssignedAt(): DateTimeInterface
    {
        return $this->assignedAt;
    }

    public function getTakenAt(): ?DateTimeInterface
    {
        return $this->takenAt;
    }

    public function getDoneAt(): ?DateTimeInterface
    {
        return $this->doneAt;
    }

    public function getDoneBy(): ?string
    {
        return $this->doneBy;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function describe(Signal $signal): void
    {
        $this->accountRef = $signal->company?->id;
        $this->accountLabel = mb_substr($signal->company?->name ?? '', 0, 255);
        $this->severity = $signal->urgent ? self::URGENT : self::ORDINARY;
        $this->title = mb_substr($signal->title, 0, 255);
        $this->detail = mb_substr($signal->detail, 0, 500);
        $this->path = mb_substr($signal->path, 0, 255);
    }

    public function assign(?User $assignee, DateTimeInterface $at): void
    {
        $this->requireOpen();
        $this->assigneeId = $assignee?->getId();
        $this->assignedAt = $at;
        $this->status = TaskStatus::New->value;
        $this->takenAt = null;
    }

    public function take(DateTimeInterface $at): void
    {
        $this->requireOpen();
        if ($this->getStatus() === TaskStatus::Taken) {
            throw new DomainException('The task is already in work');
        }
        $this->status = TaskStatus::Taken->value;
        $this->takenAt = $at;
    }

    public function finish(string $by, string $note, DateTimeInterface $at): void
    {
        $this->requireOpen();
        if ($this->getStatus() !== TaskStatus::Taken) {
            throw new DomainException('Take the task first, then finish it');
        }
        $this->close($by, $note, $at);
    }

    public function close(?string $by, string $note, DateTimeInterface $at): void
    {
        $this->requireOpen();
        $this->status = TaskStatus::Done->value;
        $this->doneAt = $at;
        $this->doneBy = $by;
        $this->note = mb_substr(trim($note), 0, 1000);
    }

    private function requireOpen(): void
    {
        if ($this->getStatus() === TaskStatus::Done) {
            throw new DomainException('The task is already done');
        }
    }
}
