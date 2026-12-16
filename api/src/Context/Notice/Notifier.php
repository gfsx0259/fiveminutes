<?php

declare(strict_types=1);

namespace App\Context\Notice;

use App\Clock;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\UuidFactoryInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final readonly class Notifier
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private MailPreferences $preferences,
        private OrganizationRepository $organizations,
        private string $from,
    ) {}

    /**
     * The notice is persisted without running the entity manager. The letter goes out at once and never breaks the action.
     */
    public function tell(User $account, NoticeKind $kind, string $title, string $body = '', string $path = '', bool $mail = true): void
    {
        $this->entityManager->persist(new Notice(
            $this->uuids->uuid4()->toString(),
            $account->getId(),
            $kind->value,
            mb_substr($title, 0, 255),
            mb_substr($body, 0, 1000),
            $path,
            $this->clock->now(),
        ));
        if ($mail && $this->preferences->allows($account, $kind)) {
            $this->mail($account->getEmail(), $title, implode("\n\n", array_filter([$body === '' ? $title : $body, $this->link($account, $path)])));
        }
    }

    public function mail(string $to, string $subject, string $text): bool
    {
        try {
            $this->mailer->send((new Email())->from($this->from)->to($to)->subject($subject)->text($text === '' ? $subject : $text));
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Letter was not sent', ['to' => $to, 'subject' => $subject, 'error' => $exception->getMessage()]);

            return false;
        }

        return true;
    }

    private function link(User $account, string $path): string
    {
        $organization = $this->organizations->findById($account->getOrganizationId());

        return $organization === null ? '' : sprintf('Open Rider: https://%s.%s%s', $account->getRole()->value, $organization->getApex(), $path === '' ? '/' : $path);
    }
}
