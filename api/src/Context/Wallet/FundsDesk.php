<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Team\TeamProfile;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Value\Money;
use Cycle\Database\DatabaseProviderInterface;
use Cycle\ORM\EntityManagerInterface;
use Cycle\ORM\ORMInterface;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class FundsDesk
{
    public const int MIN_CENTS = 100;
    public const int MAX_CENTS = 100_000_000;

    public function __construct(
        private FundsRequestRepository $requests,
        private UserRepository $users,
        private OrganizationRepository $organizations,
        private WalletLedger $ledger,
        private DatabaseProviderInterface $db,
        private ORMInterface $orm,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function cabinet(Seat $seat): array
    {
        $account = $this->users->findByPK($this->viewer($seat)->getId()) ?? throw new DomainException('Account not found');
        $profile = TeamProfile::require($account);
        $requests = $this->requests->latestOfAccount($account->getId());

        return [
            'balanceCents' => $account->getBalance()->cents(),
            ...$this->pendingSums($requests),
            'takesDeposits' => $profile->takesDeposits(),
            'canManage' => $seat->can(Permission::WalletManage),
            'methods' => $this->methods($account->getOrganizationId()),
            'requests' => array_map(fn (FundsRequest $request): array => $this->row($request), $requests),
        ];
    }

    public function requestDeposit(Seat $seat, int $amountCents, FundsMethod $method, string $reference, string $comment): FundsRequest
    {
        $account = $this->manager($seat);
        if (!TeamProfile::require($account)->takesDeposits()) {
            throw new DomainException('This cabinet does not take deposits');
        }
        $reference = $this->required($reference, 'Transaction hash or payment reference is required');
        $details = $this->organization($account->getOrganizationId())->getFundingDetails();
        if (($details[$method->value] ?? '') === '') {
            throw new InvalidArgumentException($method->label() . ' is not open for deposits');
        }
        if ($this->requests->depositReferenceTaken($account->getOrganizationId(), $reference)) {
            throw new InvalidArgumentException('A deposit with this reference was already sent');
        }

        $request = $this->open($seat, $account, FundsKind::Deposit, $method, $amountCents, $reference, null, $comment);
        $this->entityManager->persist($request);
        $this->entityManager->run();

        return $request;
    }

    public function requestWithdrawal(Seat $seat, int $amountCents, FundsMethod $method, string $destination, string $comment): FundsRequest
    {
        $account = $this->manager($seat);
        $destination = $this->required($destination, 'Wallet address or bank details are required');

        return $this->locked($account->getId(), function (User $fresh) use ($seat, $method, $amountCents, $destination, $comment): FundsRequest {
            $request = $this->open($seat, $fresh, FundsKind::Withdrawal, $method, $amountCents, null, $destination, $comment);
            if (!$fresh->getBalance()->covers(new Money($amountCents))) {
                throw new InvalidArgumentException('Withdrawal is above your balance');
            }
            $this->ledger->debitUser($fresh, new Money($amountCents), TransactionKind::Withdrawal, metadata: ['funds_request' => $request->getId()]);
            $this->entityManager->persist($request);

            return $request;
        });
    }

    public function cancel(Seat $seat, string $id): FundsRequest
    {
        $account = $this->manager($seat);
        $request = $this->requests->findByPK($id);
        if (!$request instanceof FundsRequest || $request->getAccountId() !== $account->getId()) {
            throw new DomainException('Request not found');
        }

        return $this->locked($account->getId(), function (User $fresh) use ($id, $seat): FundsRequest {
            $request = $this->pending($id);
            $request->cancel($seat->email(), $this->clock);
            $this->returnHold($fresh, $request);
            $this->entityManager->persist($request);

            return $request;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function desk(User $admin): array
    {
        $this->requireAdmin($admin);
        $requests = $this->requests->latestOfOrganization($admin->getOrganizationId());
        $byAccount = [];
        foreach ($this->requests->pendingOfOrganization($admin->getOrganizationId()) as $request) {
            $byAccount[$request->getAccountId()][] = $request;
        }

        $accounts = [];
        foreach ($this->users->findByOrganization($admin->getOrganizationId()) as $user) {
            if (!$user instanceof User || !in_array($user->getRole(), [UserRole::Partner, UserRole::Buyer], true)) {
                continue;
            }
            $accounts[$user->getId()] = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'role' => $user->getRole()->value,
                'balanceCents' => $user->getBalance()->cents(),
                ...$this->pendingSums($byAccount[$user->getId()] ?? []),
            ];
        }
        uasort($accounts, static fn (array $left, array $right): int => $right['balanceCents'] <=> $left['balanceCents']);

        return [
            'accounts' => array_values($accounts),
            'requests' => array_map(
                fn (FundsRequest $request): array => [
                    ...$this->row($request),
                    'account' => isset($accounts[$request->getAccountId()])
                        ? ['id' => $request->getAccountId(), 'email' => $accounts[$request->getAccountId()]['email'], 'role' => $accounts[$request->getAccountId()]['role']]
                        : ['id' => $request->getAccountId(), 'email' => '', 'role' => ''],
                ],
                $requests,
            ),
            'methods' => $this->methods($admin->getOrganizationId()),
        ];
    }

    public function approveDeposit(User $admin, string $id, ?int $creditedCents, string $note): FundsRequest
    {
        $request = $this->ofOrganization($admin, $id, FundsKind::Deposit);

        return $this->locked($request->getAccountId(), function (User $fresh) use ($admin, $id, $creditedCents, $note): FundsRequest {
            $request = $this->pending($id);
            $credited = $this->amount($creditedCents ?? $request->getAmountCents());
            $request->complete($credited, null, $this->optional($note), $admin->getEmail(), $this->clock);
            $this->ledger->creditUser($fresh, new Money($credited), TransactionKind::Deposit, metadata: ['funds_request' => $request->getId()]);
            $this->entityManager->persist($request);

            return $request;
        });
    }

    public function markPaid(User $admin, string $id, string $payoutReference, string $note): FundsRequest
    {
        $request = $this->ofOrganization($admin, $id, FundsKind::Withdrawal);
        $payoutReference = $this->required($payoutReference, 'Payout transaction hash or reference is required');

        return $this->locked($request->getAccountId(), function () use ($admin, $id, $payoutReference, $note): FundsRequest {
            $request = $this->pending($id);
            $request->complete($request->getAmountCents(), $payoutReference, $this->optional($note), $admin->getEmail(), $this->clock);
            $this->entityManager->persist($request);

            return $request;
        });
    }

    public function reject(User $admin, string $id, string $note): FundsRequest
    {
        $request = $this->ofOrganization($admin, $id, null);
        $note = $this->required($note, 'Tell the account why the request is rejected');

        return $this->locked($request->getAccountId(), function (User $fresh) use ($admin, $id, $note): FundsRequest {
            $request = $this->pending($id);
            $request->reject($note, $admin->getEmail(), $this->clock);
            $this->returnHold($fresh, $request);
            $this->entityManager->persist($request);

            return $request;
        });
    }

    /**
     * @param array<string, string> $details
     * @return list<array{id: string, label: string, depositDetails: ?string}>
     */
    public function setFundingDetails(User $admin, array $details): array
    {
        $this->requireAdmin($admin);
        $unknown = array_diff(array_keys($details), FundsMethod::values());
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown payment method: ' . implode(', ', $unknown));
        }
        $organization = $this->organization($admin->getOrganizationId());
        $organization->setFundingDetails($details, $this->clock);
        $this->entityManager->persist($organization);
        $this->entityManager->run();

        return $this->methods($organization->getId());
    }

    /**
     * @return list<array{id: string, label: string, depositDetails: ?string}>
     */
    private function methods(string $organizationId): array
    {
        $details = $this->organization($organizationId)->getFundingDetails();

        return array_map(
            static fn (FundsMethod $method): array => [
                'id' => $method->value,
                'label' => $method->label(),
                'depositDetails' => $details[$method->value] ?? null,
            ],
            FundsMethod::cases(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function row(FundsRequest $request): array
    {
        return [
            'id' => $request->getId(),
            'kind' => $request->getKind()->value,
            'status' => $request->getStatus()->value,
            'method' => $request->getMethod()->value,
            'methodLabel' => $request->getMethod()->label(),
            'amountCents' => $request->getAmountCents(),
            'settledCents' => $request->getSettledCents(),
            'reference' => $request->getReference(),
            'destination' => $request->getDestination(),
            'comment' => $request->getComment(),
            'payoutReference' => $request->getPayoutReference(),
            'note' => $request->getNote(),
            'requestedBy' => $request->getRequestedBy(),
            'resolvedBy' => $request->getResolvedBy(),
            'createdAt' => $request->getCreatedAt()->format(DATE_ATOM),
            'resolvedAt' => $request->getResolvedAt()?->format(DATE_ATOM),
        ];
    }

    /**
     * @param list<FundsRequest> $requests
     * @return array{pendingDepositCents: int, heldCents: int}
     */
    private function pendingSums(array $requests): array
    {
        $sums = ['pendingDepositCents' => 0, 'heldCents' => 0];
        foreach ($requests as $request) {
            if (!$request->isPending()) {
                continue;
            }
            $key = $request->getKind() === FundsKind::Deposit ? 'pendingDepositCents' : 'heldCents';
            $sums[$key] += $request->getAmountCents();
        }

        return $sums;
    }

    private function open(Seat $seat, User $account, FundsKind $kind, FundsMethod $method, int $amountCents, ?string $reference, ?string $destination, string $comment): FundsRequest
    {
        return new FundsRequest(
            $this->uuids->uuid4()->toString(),
            $account->getOrganizationId(),
            $account->getId(),
            $kind,
            $method,
            $this->amount($amountCents),
            $reference,
            $destination,
            $this->optional($comment),
            $seat->email(),
            $this->clock->now(),
        );
    }

    private function returnHold(User $account, FundsRequest $request): void
    {
        if ($request->getKind() !== FundsKind::Withdrawal) {
            return;
        }
        $this->ledger->creditUser($account, new Money($request->getAmountCents()), TransactionKind::WithdrawalReturn, metadata: ['funds_request' => $request->getId()]);
    }

    /**
     * @template T
     * @param callable(User): T $action
     * @return T
     */
    private function locked(string $accountId, callable $action): mixed
    {
        $database = $this->db->database();
        $key = 'wallet:' . $accountId;
        $database->execute('SELECT pg_advisory_lock(hashtext(?))', [$key]);
        try {
            $account = $this->fresh($accountId);
            $result = $action($account);
            $this->entityManager->run();

            return $result;
        } finally {
            $database->execute('SELECT pg_advisory_unlock(hashtext(?))', [$key]);
        }
    }

    private function fresh(string $accountId): User
    {
        $heap = $this->orm->getHeap();
        $cached = $this->users->findByPK($accountId);
        if ($cached !== null) {
            $heap->detach($cached);
        }
        $account = $this->users->findByPK($accountId);
        if (!$account instanceof User) {
            throw new DomainException('Account not found');
        }

        return $account;
    }

    private function pending(string $id): FundsRequest
    {
        $heap = $this->orm->getHeap();
        $cached = $this->requests->findByPK($id);
        if ($cached !== null) {
            $heap->detach($cached);
        }
        $request = $this->requests->findByPK($id);
        if (!$request instanceof FundsRequest) {
            throw new DomainException('Request not found');
        }
        if (!$request->isPending()) {
            throw new InvalidArgumentException('This request is already ' . $request->getStatus()->value);
        }

        return $request;
    }

    private function ofOrganization(User $admin, string $id, ?FundsKind $kind): FundsRequest
    {
        $this->requireAdmin($admin);
        $request = $this->requests->findByPK($id);
        if (!$request instanceof FundsRequest || $request->getOrganizationId() !== $admin->getOrganizationId()) {
            throw new DomainException('Request not found');
        }
        if ($kind !== null && $request->getKind() !== $kind) {
            throw new InvalidArgumentException('This is a ' . $request->getKind()->value . ' request');
        }

        return $request;
    }

    private function viewer(Seat $seat): User
    {
        $seat->authorize(Permission::WalletView);
        if ($seat->unitId() !== null) {
            throw new DomainException('The account balance is kept above your team');
        }

        return $seat->getAccount();
    }

    private function manager(Seat $seat): User
    {
        $seat->authorize(Permission::WalletManage);

        return $this->viewer($seat);
    }

    private function requireAdmin(User $admin): void
    {
        if ($admin->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can manage balances');
        }
    }

    private function organization(string $id): Organization
    {
        return $this->organizations->findById($id) ?? throw new DomainException('Organization not found');
    }

    private function amount(int $cents): int
    {
        if ($cents < self::MIN_CENTS || $cents > self::MAX_CENTS) {
            throw new InvalidArgumentException('Amount must be from $1 to $1,000,000');
        }

        return $cents;
    }

    private function required(string $value, string $message): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private function optional(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
