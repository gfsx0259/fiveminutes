<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Postback\PostbackRequest;
use App\Context\Postback\PostbackSender;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use Doctrine\Common\Collections\Collection;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * A partner connects the CRM of an adapter: fills its fields in and says which orders go there.
 */
final readonly class CrmConnectionDesk
{
    private const int VALUE_LIMIT = 2000;

    public function __construct(
        private CrmConnectionRepository $connections,
        private CrmAdapterRepository $adapters,
        private CrmVault $vault,
        private CrmConnectionKit $kit,
        private CrmMasker $masker,
        private CrmJournal $journal,
        private CrmPuller $puller,
        private CrmDeliveryRepository $deliveries,
        private CrmRequestBuilder $requests,
        private CrmAnswerReader $answers,
        private PostbackSender $sender,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return Collection<int, CrmConnection>
     */
    public function list(User $account): Collection
    {
        $this->requirePartner($account);

        return $this->connections->findForAccount($account->getId());
    }

    /**
     * The adapters a partner can pick: the active ones of the organization.
     *
     * @return list<CrmAdapter>
     */
    public function adapters(User $account): array
    {
        $this->requirePartner($account);
        $found = array_values(array_filter(
            $this->adapters->findForOrganization($account->getOrganizationId())->toArray(),
            static fn (CrmAdapter $adapter): bool => $adapter->isActive(),
        ));
        usort($found, static fn (CrmAdapter $left, CrmAdapter $right): int => strcasecmp($left->getName(), $right->getName()));

        return $found;
    }

    /**
     * @param array<mixed, mixed> $values What the partner typed; a secret left empty or masked is kept as it was
     */
    public function create(User $account, string $adapterId, string $name, string $scope, array $values, bool $active): CrmConnection
    {
        $this->requirePartner($account);
        $adapter = $this->adapter($account, $adapterId);
        $name = $this->name($name, $adapter);
        $scope = $this->scope($scope);
        $stored = $this->values($adapter, $values, []);
        $this->requireRoom($account, null, $scope, $active);
        $now = $this->clock->now();
        $connection = new CrmConnection(
            $this->uuids->uuid4()->toString(),
            $account->getOrganizationId(),
            $account->getId(),
            $adapter->getId(),
            $name,
            $scope,
            $stored,
            $active,
            $now,
            $now,
        );
        $this->entityManager->persist($connection);
        $this->entityManager->run();

        return $connection;
    }

    /**
     * @param array<mixed, mixed> $values
     */
    public function update(User $account, string $id, string $adapterId, string $name, string $scope, array $values, bool $active): CrmConnection
    {
        $connection = $this->owned($account, $id);
        if ($connection->getAdapterId() !== $adapterId) {
            throw new InvalidArgumentException('The adapter of a connection cannot be changed: connect again');
        }
        $adapter = $this->adapterOf($connection);
        $scope = $this->scope($scope);
        $stored = $this->values($adapter, $values, $connection->getValues());
        $this->requireRoom($account, $connection->getId(), $scope, $active);
        $connection->revise($this->name($name, $adapter), $scope, $stored, $active, $this->clock->now());
        $this->entityManager->persist($connection);
        $this->entityManager->run();

        return $connection;
    }

    public function switch(User $account, string $id, bool $active): CrmConnection
    {
        $connection = $this->owned($account, $id);
        $this->requireRoom($account, $connection->getId(), $connection->getScope(), $active);
        $connection->switch($active, $this->clock->now());
        $this->entityManager->persist($connection);
        $this->entityManager->run();

        return $connection;
    }

    public function delete(User $account, string $id): void
    {
        $connection = $this->owned($account, $id);
        $this->entityManager->delete($connection);
        $this->entityManager->run();
    }

    /**
     * Builds the request for a sample lead and, unless `$dry`, sends it. Secrets are masked in what is returned.
     *
     * @return array{request: PostbackRequest, sent: bool, status: ?int, body: string, error: string, durationMs: int, answer: ?CrmAnswer}
     */
    public function test(User $account, string $id, bool $dry): array
    {
        $connection = $this->owned($account, $id);
        $adapter = $this->adapterOf($connection);
        $request = $this->requests->build($adapter->getPushSchema(), $this->kit->context($adapter, $connection, CrmLeadValues::sample()));
        $secrets = $this->kit->secrets($adapter, $connection);
        if ($dry) {
            return ['request' => $this->masker->request($request, $secrets), 'sent' => false, 'status' => null, 'body' => '', 'error' => '', 'durationMs' => 0, 'answer' => null];
        }
        $probe = $this->sender->probe($request);
        /** @var array<string, mixed> $response */
        $response = $adapter->getPushSchema()['response'] ?? [];
        $answer = $probe->code === null ? null : $this->answers->read($response, $probe->code, $probe->body);
        $this->journal->record(
            $this->uuids->uuid4()->toString(),
            1,
            $connection,
            null,
            CrmDelivery::PUSH,
            true,
            $answer?->accepted === true ? CrmDelivery::SENT : CrmDelivery::FAILED,
            $request,
            $probe->code,
            $probe->body,
            $answer?->accepted === true ? '' : ($probe->error !== '' ? $probe->error : ($answer?->error ?: 'HTTP ' . $probe->code)),
            $answer,
            $probe->durationMs,
            null,
            $secrets,
        );

        return [
            'request' => $this->masker->request($request, $secrets),
            'sent' => true,
            'status' => $probe->code,
            'body' => $this->masker->text(mb_substr($probe->body, 0, self::VALUE_LIMIT), $secrets),
            'error' => $this->masker->text($probe->error, $secrets),
            'durationMs' => $probe->durationMs,
            'answer' => $answer,
        ];
    }

    /**
     * Asks the CRM right now which pushed leads have deposited ("check status now").
     */
    public function pull(User $account, string $id): CrmPullResult
    {
        $connection = $this->owned($account, $id);
        $adapter = $this->adapterOf($connection);
        if ($adapter->getPullSchema() === null) {
            throw new DomainException('This CRM does not report deposits');
        }
        if ($connection->getScope() === CrmConnection::SCOPE_CPL) {
            throw new DomainException('CPL leads are paid on delivery, there is nothing to check');
        }

        return $this->puller->run($connection, true);
    }

    /**
     * The newest journal entries of the connections, newest first, a few for each.
     *
     * @param list<string> $connectionIds
     * @return Collection<int, CrmDelivery>
     */
    public function journal(array $connectionIds, int $perConnection): Collection
    {
        return $this->deliveries->latest($connectionIds, $perConnection);
    }

    /**
     * What the dashboard shows for a connection: secrets as a mask with the tail of the value.
     *
     * @return array<string, string>
     */
    public function shown(CrmAdapter $adapter, CrmConnection $connection): array
    {
        $shown = [];
        foreach ($adapter->getFields() as $field) {
            $value = $connection->getValues()[$field['key']] ?? '';
            $shown[$field['key']] = $field['secret'] && $value !== '' ? CrmVault::mask($this->vault->open($value)) : $value;
        }

        return $shown;
    }

    public function adapterOf(CrmConnection $connection): CrmAdapter
    {
        $adapter = $this->adapters->findById($connection->getAdapterId());
        if ($adapter === null) {
            throw new CrmConnectionMissingException('The adapter of this connection was deleted');
        }

        return $adapter;
    }

    /**
     * @param array<mixed, mixed> $input
     * @param array<string, string> $existing
     * @return array<string, string>
     */
    private function values(CrmAdapter $adapter, array $input, array $existing): array
    {
        $stored = [];
        foreach ($adapter->getFields() as $field) {
            $key = $field['key'];
            $typed = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if (mb_strlen($typed) > self::VALUE_LIMIT) {
                throw new InvalidArgumentException(sprintf('%s is longer than %d characters', $key, self::VALUE_LIMIT));
            }
            if ($field['secret']) {
                $keep = $typed === '' || str_starts_with($typed, CrmVault::MASK);
                $value = $keep ? ($existing[$key] ?? '') : $this->vault->seal($typed);
            } else {
                $value = $typed;
            }
            if ($value === '' && $field['required'] && ($field['default'] ?? null) === null) {
                throw new InvalidArgumentException(sprintf('%s is required', $key));
            }
            $stored[$key] = $value;
        }

        return $stored;
    }

    /**
     * Two active connections must never fit one lead: either one `all`, or at most one `cpl` and one `cpa`.
     */
    private function requireRoom(User $account, ?string $except, string $scope, bool $active): void
    {
        if (!$active) {
            return;
        }
        foreach ($this->connections->findForAccount($account->getId()) as $other) {
            if (!$other->isActive() || $other->getId() === $except) {
                continue;
            }
            if ($other->getScope() === CrmConnection::SCOPE_ALL) {
                throw new DomainException(sprintf('"%s" already takes every order. Pause it or narrow it to CPL or CPA first', $other->getName()));
            }
            if ($scope === CrmConnection::SCOPE_ALL) {
                throw new DomainException(sprintf('A connection for every order cannot live next to "%s". Pause it first', $other->getName()));
            }
            if ($other->getScope() === $scope) {
                throw new DomainException(sprintf('"%s" already takes %s orders', $other->getName(), strtoupper($scope)));
            }
        }
    }

    private function adapter(User $account, string $id): CrmAdapter
    {
        $adapter = $this->adapters->findById($id);
        if ($adapter === null || $adapter->getOrganizationId() !== $account->getOrganizationId() || !$adapter->isActive()) {
            throw new InvalidArgumentException('Pick a CRM from the list');
        }

        return $adapter;
    }

    private function owned(User $account, string $id): CrmConnection
    {
        $this->requirePartner($account);
        $connection = $this->connections->findById($id);
        if ($connection === null || $connection->getAccountId() !== $account->getId()) {
            throw new CrmConnectionMissingException('Connection was not found');
        }

        return $connection;
    }

    private function name(string $name, CrmAdapter $adapter): string
    {
        $name = trim($name);
        if ($name === '') {
            $name = $adapter->getName();
        }
        if (mb_strlen($name) > 80) {
            throw new InvalidArgumentException('Name must be up to 80 characters');
        }

        return $name;
    }

    private function scope(string $scope): string
    {
        if (!in_array($scope, CrmConnection::SCOPES, true)) {
            throw new InvalidArgumentException('Scope must be all, cpl or cpa');
        }

        return $scope;
    }

    private function requirePartner(User $account): void
    {
        if ($account->getRole() !== UserRole::Partner) {
            throw new DomainException('Only a partner connects a CRM');
        }
    }
}
