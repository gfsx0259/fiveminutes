<?php

declare(strict_types=1);

namespace App\Context\Queue;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\User;
use App\Infrastructure\Kafka\KafkaMessage;
use App\Infrastructure\Kafka\KafkaProducer;
use Cycle\Database\DatabaseProviderInterface;
use Cycle\ORM\EntityManagerInterface;
use Ramsey\Uuid\UuidFactoryInterface;
use Throwable;

final readonly class FailedMessageDesk
{
    private const int SHOWN = 500;

    private const array TITLES = [
        'lead:match' => 'Lead matching',
        'wallet:settle' => 'Balance settlement',
        'postback:dispatch' => 'Postback routing',
        'postback:deliver' => 'Postback delivery',
        'crm:dispatch' => 'CRM routing',
        'crm:push' => 'CRM delivery',
    ];

    private const array CATEGORIES = [
        'wallet:settle' => EventCategory::Money,
        'lead:match' => EventCategory::Marketplace,
    ];

    public function __construct(
        private FailedMessageRepository $messages,
        private MessageOrigin $origin,
        private OrganizationRepository $organizations,
        private AdminGate $gate,
        private AdminJournal $journal,
        private KafkaProducer $producer,
        private DatabaseProviderInterface $db,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function park(string $worker, KafkaMessage $source, Throwable $error, int $attempts): FailedMessage
    {
        $this->entityManager->clean(true);
        $payload = $this->clean((string) $source->value);
        $origin = $this->origin->of($payload);
        $message = new FailedMessage(
            $this->uuids->uuid4()->toString(),
            $worker,
            $source->topic,
            $source->group,
            mb_substr($this->clean((string) $source->key), 0, 255),
            $payload,
            mb_substr($this->clean($error->getMessage()), 0, 1000),
            $attempts,
            $origin['organizationId'],
            $origin['leadUuid'],
            $this->clock->now(),
        );
        $this->entityManager->persist($message);
        $organizationId = $origin['organizationId'];
        if ($organizationId !== null && $this->organizations->findById($organizationId) !== null) {
            $this->journal->system(
                $organizationId,
                self::CATEGORIES[$worker] ?? EventCategory::Integrations,
                sprintf(
                    '%s failed%s and was set aside: %s',
                    $this->title($worker),
                    $origin['leadUuid'] === null ? '' : ' for lead ' . $origin['leadUuid'],
                    mb_substr(explode("\n", $message->getError(), 2)[0], 0, 200),
                ),
            );
        }
        $this->entityManager->run();

        return $message;
    }

    /**
     * @return array{messages: list<array<string, mixed>>, waiting: int}
     */
    public function list(User $admin): array
    {
        $this->gate->require($admin, AdminRole::Money);
        $messages = $this->messages->latestOf($admin->getOrganizationId(), self::SHOWN);

        return [
            'messages' => array_values($messages->map($this->row(...))->toArray()),
            'waiting' => $messages->filter(static fn (FailedMessage $message): bool => $message->getResolvedAt() === null)->count(),
        ];
    }

    /**
     * @return array{messages: list<array<string, mixed>>, waiting: int}
     */
    public function retry(User $admin, string $id): array
    {
        $this->gate->require($admin, AdminRole::Money);
        $message = $this->messages->findByPK($id);
        if (
            !$message instanceof FailedMessage
            || ($message->getOrganizationId() !== null && $message->getOrganizationId() !== $admin->getOrganizationId())
        ) {
            throw new FailedMessageMissingException();
        }
        $this->resend($id);
        $this->journal->record(
            $admin,
            self::CATEGORIES[$message->getWorker()] ?? EventCategory::Integrations,
            sprintf(
                'Sent a failed message again: %s%s',
                $this->title($message->getWorker()),
                $message->getLeadUuid() === null ? '' : ', lead ' . $message->getLeadUuid(),
            ),
        );
        $this->entityManager->run();

        return $this->list($admin);
    }

    public function resend(string $id): FailedMessage
    {
        $this->entityManager->clean(true);

        return $this->db->database()->transaction(function () use ($id): FailedMessage {
            $message = $this->messages->lock($id) ?? throw new FailedMessageMissingException();
            $message->resolve($this->clock->now());
            $this->entityManager->persist($message);
            $this->entityManager->run();
            $this->producer->send($message->getTopic(), $message->getPayload(), $message->getKey(), $message->getGroup());

            return $message;
        });
    }

    public function title(string $worker): string
    {
        return self::TITLES[$worker] ?? $worker;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(FailedMessage $message): array
    {
        return [
            'id' => $message->getId(),
            'worker' => $message->getWorker(),
            'title' => $this->title($message->getWorker()),
            'leadUuid' => $message->getLeadUuid(),
            'error' => $message->getError(),
            'attempts' => $message->getAttempts(),
            'at' => $message->getCreatedAt()->getTimestamp() * 1000,
            'resolvedAt' => $message->getResolvedAt() === null ? null : $message->getResolvedAt()->getTimestamp() * 1000,
        ];
    }

    private function clean(string $text): string
    {
        return str_replace("\0", '', mb_scrub($text, 'UTF-8'));
    }
}
