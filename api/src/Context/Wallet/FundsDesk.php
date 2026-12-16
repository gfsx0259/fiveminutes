<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\CompanyRepository;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Team\TeamProfile;
use App\Context\User\AccountStanding;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Value\Money;
use Cycle\ORM\EntityManagerInterface;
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
        private WalletLock $lock,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private PayoutWalletDesk $payoutWallets,
        private PayoutWalletRepository $walletRepository,
        private AdminGate $gate,
        private AdminJournal $journal,
        private Notifier $notifier,
        private CompanyRepository $companies,
        private PartnerFunds $funds,
        private AccountStanding $standing,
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
            'reservedCents' => $this->funds->reservedCents($account),
            ...$this->pendingSums($requests),
            'takesDeposits' => $profile->takesDeposits(),
            'canManage' => $seat->can(Permission::WalletManage),
            'methods' => $this->methods($account->getOrganizationId()),
            'requests' => $this->rows($requests),
        ];
    }

    public function requestDeposit(Seat $seat, int $amountCents, FundsMethod $method, string $reference, string $comment, string $sender = ''): FundsRequest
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

        $request = $this->open($seat, $account, FundsKind::Deposit, $method, $amountCents, $reference, null, $comment, $this->optional($sender));
        if ($request->getSender() !== null) {
            $wallet = $this->payoutWallets->ensure($account->getOrganizationId(), $account->getId(), WalletDirection::In, $method, $request->getSender());
            $request->attach($wallet);
        }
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
            $wallet = $this->payoutWallets->ensure($fresh->getOrganizationId(), $fresh->getId(), WalletDirection::Out, $method, $destination);
            $this->payoutWallets->requireUsable($wallet);
            $request->attach($wallet);
            $this->standing->requireNotBlocked($fresh);
            $this->requireFree($fresh, $amountCents);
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
        $this->requireMoney($admin);
        $requests = [];
        foreach ($this->requests->latestOfOrganization($admin->getOrganizationId()) as $request) {
            $requests[$request->getId()] = $request;
        }
        $byAccount = [];
        foreach ($this->requests->pendingOfOrganization($admin->getOrganizationId()) as $request) {
            $byAccount[$request->getAccountId()][] = $request;
            $requests[$request->getId()] ??= $request;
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
                fn (array $row): array => [
                    ...$row,
                    'account' => isset($accounts[$row['accountId']])
                        ? ['id' => $row['accountId'], 'email' => $accounts[$row['accountId']]['email'], 'role' => $accounts[$row['accountId']]['role']]
                        : ['id' => $row['accountId'], 'email' => '', 'role' => ''],
                ],
                $this->rows(array_values($requests)),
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
            $sender = $this->walletOf($request);
            if ($sender instanceof PayoutWallet) {
                $this->payoutWallets->verify($sender, $admin->getEmail());
            }
            $this->entityManager->persist($request);
            $this->announce($admin, $fresh, $request, NoticeKind::DepositCredited, 'Deposit credited', $this->dollars($credited) . ' was added to your balance.', 'Credited deposit ' . $this->dollars($credited));

            return $request;
        });
    }

    public function markPaid(User $admin, string $id, string $payoutReference, string $note): FundsRequest
    {
        $request = $this->ofOrganization($admin, $id, FundsKind::Withdrawal);
        $payoutReference = $this->required($payoutReference, 'Payout transaction hash or reference is required');

        return $this->locked($request->getAccountId(), function (User $fresh) use ($admin, $id, $payoutReference, $note): FundsRequest {
            $request = $this->pending($id);
            $this->payoutWallets->requirePayable($this->walletOf($request));
            $request->complete($request->getAmountCents(), $payoutReference, $this->optional($note), $admin->getEmail(), $this->clock);
            $this->entityManager->persist($request);
            $this->announce($admin, $fresh, $request, NoticeKind::WithdrawalPaid, 'Withdrawal paid', $this->dollars($request->getAmountCents()) . ' was sent to ' . $this->shown($request->getDestination()) . '. Reference: ' . $payoutReference, 'Marked withdrawal ' . $this->dollars($request->getAmountCents()) . ' as paid');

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
            $kind = $request->getKind()->value;
            $this->announce($admin, $fresh, $request, NoticeKind::FundsRejected, 'Request rejected', 'Your ' . $kind . ' of ' . $this->dollars($request->getAmountCents()) . ' was rejected: ' . $note . ($request->getKind() === FundsKind::Withdrawal ? '. The amount is back on your balance.' : ''), 'Rejected ' . $kind . ' ' . $this->dollars($request->getAmountCents()) . ': ' . $note);

            return $request;
        });
    }

    /**
     * @param array<string, string> $details
     * @return list<array{id: string, label: string, depositDetails: ?string}>
     */
    public function setFundingDetails(User $admin, array $details): array
    {
        $this->requireMoney($admin);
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
    public function present(FundsRequest $request): array
    {
        $walletId = $request->getWalletId();

        return $this->row($request, $walletId === null ? null : $this->walletRepository->findById($walletId));
    }

    /**
     * @param list<FundsRequest> $requests
     * @return list<array<string, mixed>>
     */
    private function rows(array $requests): array
    {
        $ids = [];
        foreach ($requests as $request) {
            if ($request->getWalletId() !== null) {
                $ids[] = $request->getWalletId();
            }
        }
        $wallets = [];
        foreach ($this->walletRepository->findByIds($ids) as $wallet) {
            $wallets[$wallet->getId()] = $wallet;
        }

        return array_map(
            fn (FundsRequest $request): array => $this->row($request, $wallets[$request->getWalletId() ?? ''] ?? null),
            $requests,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function row(FundsRequest $request, ?PayoutWallet $wallet): array
    {
        return [
            'id' => $request->getId(),
            'accountId' => $request->getAccountId(),
            'kind' => $request->getKind()->value,
            'status' => $request->getStatus()->value,
            'method' => $request->getMethod()->value,
            'methodLabel' => $request->getMethod()->label(),
            'amountCents' => $request->getAmountCents(),
            'settledCents' => $request->getSettledCents(),
            'reference' => $request->getReference(),
            'destination' => $request->getDestination(),
            'sender' => $request->getSender(),
            'comment' => $request->getComment(),
            'payoutReference' => $request->getPayoutReference(),
            'note' => $request->getNote(),
            'requestedBy' => $request->getRequestedBy(),
            'resolvedBy' => $request->getResolvedBy(),
            'createdAt' => $request->getCreatedAt()->format(DATE_ATOM),
            'resolvedAt' => $request->getResolvedAt()?->format(DATE_ATOM),
            'walletId' => $wallet?->getId(),
            'walletState' => $wallet?->getState()->value,
            'walletSuspicious' => $wallet?->isSuspicious() ?? false,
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

    private function open(Seat $seat, User $account, FundsKind $kind, FundsMethod $method, int $amountCents, ?string $reference, ?string $destination, string $comment, ?string $sender = null): FundsRequest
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
            $sender,
        );
    }

    private function walletOf(FundsRequest $request): ?PayoutWallet
    {
        $id = $request->getWalletId();

        return $id === null ? null : $this->walletRepository->findById($id);
    }

    private function announce(User $admin, User $account, FundsRequest $request, NoticeKind $kind, string $title, string $body, string $event): void
    {
        $company = $this->companies->findByAccount($account->getId());
        $this->journal->record(
            $admin,
            EventCategory::Money,
            $event,
            new EventTarget('account', $account->getId(), $company?->getName() ?? $account->getEmail()),
        );
        $this->notifier->tell($account, $kind, $title, $body, '/balance?request=' . $request->getId());
    }

    private function requireFree(User $account, int $amountCents): void
    {
        if (!$account->getBalance()->covers(new Money($amountCents))) {
            throw new InvalidArgumentException('Withdrawal is above your balance');
        }
        if (!$this->funds->covers($account, new Money($amountCents))) {
            throw new InvalidArgumentException(sprintf(
                '%s is kept for leads that are already sold to you, so you can withdraw up to %s',
                $this->dollars($this->funds->reservedCents($account)),
                $this->dollars($this->funds->availableCents($account)),
            ));
        }
    }

    private function dollars(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }

    private function shown(?string $destination): string
    {
        $text = (string) $destination;

        return mb_strlen($text) > 14 ? mb_substr($text, 0, 6) . '...' . mb_substr($text, -4) : $text;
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
        return $this->lock->hold([$accountId], function () use ($accountId, $action): mixed {
            $account = $this->lock->fresh($this->users, $accountId);
            if (!$account instanceof User) {
                throw new DomainException('Account not found');
            }
            $result = $action($account);
            $this->entityManager->run();

            return $result;
        });
    }

    private function pending(string $id): FundsRequest
    {
        $request = $this->lock->fresh($this->requests, $id);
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
        $this->requireMoney($admin);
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

    private function requireMoney(User $admin): void
    {
        $this->gate->require($admin, AdminRole::Money);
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
