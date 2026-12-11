<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Clock;
use App\Value\Money;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use DomainException;

#[Entity(repository: FundsRequestRepository::class, table: 'funds_requests')]
class FundsRequest
{
    #[Column(type: 'string')]
    private readonly string $kind;

    #[Column(type: 'string')]
    private string $status;

    #[Column(type: 'string')]
    private readonly string $method;

    #[Column(type: 'integer', name: 'settled_cents', nullable: true, typecast: 'int')]
    private ?int $settledCents = null;

    #[Column(type: 'string', name: 'payout_reference', nullable: true)]
    private ?string $payoutReference = null;

    #[Column(type: 'string', nullable: true)]
    private ?string $note = null;

    #[Column(type: 'string', name: 'resolved_by', nullable: true)]
    private ?string $resolvedBy = null;

    #[Column(type: 'datetime', name: 'resolved_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $resolvedAt = null;

    #[Column(type: 'uuid', name: 'wallet_id', nullable: true)]
    private ?string $walletId = null;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        FundsKind $kind,
        FundsMethod $method,
        #[Column(type: 'integer', name: 'amount_cents', typecast: 'int')]
        private readonly int $amountCents,
        #[Column(type: 'string', nullable: true)]
        private readonly ?string $reference,
        #[Column(type: 'string', nullable: true)]
        private readonly ?string $destination,
        #[Column(type: 'string', nullable: true)]
        private readonly ?string $comment,
        #[Column(type: 'string', name: 'requested_by')]
        private readonly string $requestedBy,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'string', nullable: true)]
        private readonly ?string $sender = null,
    ) {
        new Money($this->amountCents);
        $this->kind = $kind->value;
        $this->method = $method->value;
        $this->status = FundsStatus::Pending->value;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getKind(): FundsKind
    {
        return FundsKind::from($this->kind);
    }

    public function getStatus(): FundsStatus
    {
        return FundsStatus::from($this->status);
    }

    public function isPending(): bool
    {
        return $this->getStatus() === FundsStatus::Pending;
    }

    public function getMethod(): FundsMethod
    {
        return FundsMethod::from($this->method);
    }

    public function getAmountCents(): int
    {
        return $this->amountCents;
    }

    public function getSettledCents(): ?int
    {
        return $this->settledCents;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getDestination(): ?string
    {
        return $this->destination;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getPayoutReference(): ?string
    {
        return $this->payoutReference;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getSender(): ?string
    {
        return $this->sender;
    }

    public function getWalletId(): ?string
    {
        return $this->walletId;
    }

    public function attach(PayoutWallet $wallet): void
    {
        $this->walletId = $wallet->getId();
    }

    public function getRequestedBy(): string
    {
        return $this->requestedBy;
    }

    public function getResolvedBy(): ?string
    {
        return $this->resolvedBy;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?DateTimeInterface
    {
        return $this->resolvedAt;
    }

    public function complete(int $settledCents, ?string $payoutReference, ?string $note, string $by, Clock $clock): void
    {
        $this->resolve(FundsStatus::Completed, $note, $by, $clock);
        $this->settledCents = (new Money($settledCents))->cents();
        $this->payoutReference = $payoutReference;
    }

    public function reject(string $note, string $by, Clock $clock): void
    {
        $this->resolve(FundsStatus::Rejected, $note, $by, $clock);
    }

    public function cancel(string $by, Clock $clock): void
    {
        $this->resolve(FundsStatus::Cancelled, null, $by, $clock);
    }

    private function resolve(FundsStatus $status, ?string $note, string $by, Clock $clock): void
    {
        if (!$this->isPending()) {
            throw new DomainException('This request is already ' . $this->status);
        }
        $this->status = $status->value;
        $this->note = $note;
        $this->resolvedBy = $by;
        $this->resolvedAt = $clock->now();
    }
}
