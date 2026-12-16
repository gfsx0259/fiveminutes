<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;

#[Entity(repository: PayoutWalletRepository::class, table: 'wallets')]
class PayoutWallet
{
    #[Column(type: 'string')]
    private readonly string $direction;

    #[Column(type: 'string')]
    private readonly string $method;

    #[Column(type: 'string')]
    private string $state = 'pending';

    #[Column(type: 'boolean', typecast: 'bool')]
    private bool $suspicious = false;

    #[Column(type: 'string', name: 'decided_by', nullable: true)]
    private ?string $decidedBy = null;

    #[Column(type: 'datetime', name: 'decided_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $decidedAt = null;

    #[Column(type: 'string')]
    private string $note = '';

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        WalletDirection $direction,
        FundsMethod $method,
        #[Column(type: 'string')]
        private readonly string $address,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
    ) {
        if (trim($this->address) === '') {
            throw new InvalidArgumentException('Wallet address is required');
        }
        $this->direction = $direction->value;
        $this->method = $method->value;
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

    public function getDirection(): WalletDirection
    {
        return WalletDirection::from($this->direction);
    }

    public function getMethod(): FundsMethod
    {
        return FundsMethod::from($this->method);
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getState(): PayoutWalletState
    {
        return PayoutWalletState::from($this->state);
    }

    public function isVerified(): bool
    {
        return $this->state === PayoutWalletState::Verified->value;
    }

    public function isRejected(): bool
    {
        return $this->state === PayoutWalletState::Rejected->value;
    }

    public function isSuspicious(): bool
    {
        return $this->suspicious;
    }

    public function getDecidedBy(): ?string
    {
        return $this->decidedBy;
    }

    public function getDecidedAt(): ?DateTimeInterface
    {
        return $this->decidedAt;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function decide(PayoutWalletState $state, string $by, string $note, DateTimeInterface $at): void
    {
        $this->state = $state->value;
        $pending = $state === PayoutWalletState::Pending;
        $this->decidedBy = $pending ? null : $by;
        $this->decidedAt = $pending ? null : $at;
        $this->note = $pending ? '' : mb_substr(trim($note), 0, 500);
    }

    public function flag(bool $suspicious): void
    {
        $this->suspicious = $suspicious;
    }
}
