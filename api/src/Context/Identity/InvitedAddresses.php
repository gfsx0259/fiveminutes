<?php

declare(strict_types=1);

namespace App\Context\Identity;

use App\Clock;
use App\Context\Team\MemberRepository;
use App\Context\User\InviteRepository;

final readonly class InvitedAddresses
{
    public function __construct(
        private InviteRepository $invites,
        private MemberRepository $members,
        private Clock $clock,
    ) {}

    public function has(string $email): bool
    {
        if ($this->invites->findActiveByEmail($email) !== null) {
            return true;
        }

        $member = $this->members->findByEmail($email);

        return $member !== null && !$member->hasJoined() && !$member->isExpired($this->clock->now());
    }
}
