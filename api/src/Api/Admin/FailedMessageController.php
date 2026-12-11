<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Context\Queue\FailedMessageDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;

final readonly class FailedMessageController
{
    public function __construct(
        private ControlReply $reply,
        private FailedMessageDesk $messages,
    ) {}

    public function index(): ResponseInterface
    {
        return $this->reply->json(fn (User $admin): array => $this->messages->list($admin));
    }

    public function retry(): ResponseInterface
    {
        return $this->reply->json(fn (User $admin): array => $this->messages->retry($admin, $this->reply->id()));
    }
}
