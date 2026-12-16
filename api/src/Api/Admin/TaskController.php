<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\TaskFinishForm;
use App\Api\Form\Admin\TaskHandOverForm;
use App\Context\Task\TaskBoard;
use App\Context\Task\TaskDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;

final readonly class TaskController
{
    public function __construct(
        private ControlReply $reply,
        private TaskBoard $board,
        private TaskDesk $tasks,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->reply->json(fn (User $admin): array => $this->board->payload($admin));
    }

    public function take(): ResponseInterface
    {
        return $this->reply->json(function (User $admin): array {
            $this->tasks->take($admin, $this->reply->id());

            return $this->board->payload($admin);
        });
    }

    public function finish(TaskFinishForm $form): ResponseInterface
    {
        return $this->reply->json(function (User $admin) use ($form): array {
            $this->tasks->finish($admin, $this->reply->id(), $form->note);

            return $this->board->payload($admin);
        });
    }

    public function handOver(TaskHandOverForm $form): ResponseInterface
    {
        return $this->reply->json(function (User $admin) use ($form): array {
            $this->tasks->handOver($admin, $this->reply->id(), $form->manager);

            return $this->board->payload($admin);
        });
    }
}
