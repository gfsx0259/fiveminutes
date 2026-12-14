<?php

declare(strict_types=1);

namespace App\Context\Account;

use App\Clock;
use App\Context\Notice\MailPreferences;
use App\Context\Team\Seat;
use Cycle\ORM\EntityManagerInterface;
use DomainException;

final readonly class ProfileDesk
{
    private const string ZONE = 'timezone';

    public function __construct(
        private MailPreferences $mail,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(Seat $seat): array
    {
        $account = $seat->getAccount();
        $zone = $account->getMeta()[self::ZONE] ?? 'UTC';

        return [
            'name' => $account->getName(),
            'email' => $account->getEmail(),
            'timezone' => is_string($zone) ? $zone : 'UTC',
            'mail' => $this->mail->of($account),
            'editable' => $seat->isOwner() && $seat->getImpersonator() === null,
        ];
    }

    /**
     * @param array<string, bool> $mail
     * @return array<string, mixed>
     */
    public function save(Seat $seat, string $name, string $timezone, array $mail): array
    {
        if (!$seat->isOwner() || $seat->getImpersonator() !== null) {
            throw new DomainException('Only the account owner can change the profile');
        }
        $account = $seat->getAccount();
        $account->rename($name, $this->clock);
        $account->putMeta(self::ZONE, $timezone, $this->clock);
        $this->mail->save($account, $mail, $this->clock);
        $this->entityManager->persist($account);
        $this->entityManager->run();

        return $this->present($seat);
    }
}
