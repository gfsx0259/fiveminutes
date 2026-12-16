<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Clock;
use App\Context\User\User;

final readonly class MailPreferences
{
    private const string KEY = 'mail';

    /**
     * @return array<string, bool>
     */
    public function of(User $account): array
    {
        $stored = $account->getMeta()[self::KEY] ?? [];
        $stored = is_array($stored) ? $stored : [];
        $topics = [];
        foreach (MailTopic::cases() as $topic) {
            $topics[$topic->value] = ($stored[$topic->value] ?? true) !== false;
        }

        return $topics;
    }

    public function allows(User $account, NoticeKind $kind): bool
    {
        return $kind->isMandatory() || $this->of($account)[$kind->topic()->value];
    }

    /**
     * @param array<string, bool> $choice
     */
    public function save(User $account, array $choice, Clock $clock): void
    {
        $topics = $this->of($account);
        foreach ($choice as $topic => $on) {
            if (isset($topics[$topic])) {
                $topics[$topic] = $on;
            }
        }
        $account->putMeta(self::KEY, $topics, $clock);
    }
}
