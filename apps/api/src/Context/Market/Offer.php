<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Value\Geo;
use App\Value\Volume;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use DomainException;
use InvalidArgumentException;

#[Entity(repository: OfferRepository::class, table: 'offers')]
class Offer
{
    #[Column(type: 'string')]
    private readonly string $geo;

    #[Column(type: 'string')]
    private string $status;

    #[Column(type: 'integer', name: 'supplied_count', typecast: 'int')]
    private int $suppliedCount;

    #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
    private DateTimeInterface $updatedAt;

    #[Column(type: 'string', name: 'decided_by', nullable: true)]
    private ?string $decidedBy = null;

    #[Column(type: 'datetime', name: 'decided_at', nullable: true, typecast: 'datetime')]
    private ?DateTimeInterface $decidedAt = null;

    #[Column(type: 'string', name: 'decision_note')]
    private string $decisionNote = '';

    #[Column(type: 'integer', name: 'requested_volume', nullable: true, typecast: 'int')]
    private ?int $requestedVolume = null;

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'buyer_id')]
        private readonly string $buyerId,
        #[Column(type: 'uuid', name: 'preset_id')]
        private readonly string $presetId,
        string $geo,
        #[Column(type: 'integer', typecast: 'int')]
        private int $volume,
        #[Column(type: 'boolean', typecast: 'bool')]
        private readonly bool $stock,
        #[Column(type: 'date', name: 'service_on', nullable: true, typecast: 'datetime')]
        private readonly ?DateTimeInterface $serviceOn,
        int $suppliedCount,
        string $status,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        DateTimeInterface $updatedAt,
    ) {
        if ($this->stock === ($this->serviceOn !== null)) {
            throw new InvalidArgumentException('A day offer has a date and a stock offer does not');
        }
        new Volume($this->volume);
        if ($suppliedCount < 0 || $suppliedCount > $this->volume) {
            throw new InvalidArgumentException('Supplied count must sit inside the volume');
        }
        $this->geo = (new Geo($geo))->toString();
        $this->suppliedCount = $suppliedCount;
        $this->status = OfferStatus::from($status)->value;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getBuyerId(): string
    {
        return $this->buyerId;
    }

    public function getPresetId(): string
    {
        return $this->presetId;
    }

    public function getGeo(): string
    {
        return $this->geo;
    }

    public function getVolume(): int
    {
        return $this->volume;
    }

    public function getSuppliedCount(): int
    {
        return $this->suppliedCount;
    }

    public function isStock(): bool
    {
        return $this->stock;
    }

    public function getServiceOn(): ?DateTimeInterface
    {
        return $this->serviceOn;
    }

    public function getStatus(): OfferStatus
    {
        return OfferStatus::from($this->status);
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function covers(string $presetId, string $geo, bool $stock, ?string $day): bool
    {
        if ($this->presetId !== $presetId || $this->geo !== strtoupper($geo) || $this->stock !== $stock) {
            return false;
        }
        if ($stock) {
            return true;
        }

        return $this->serviceOn !== null && $this->serviceOn->format('Y-m-d') === $day;
    }

    public function hasRoom(): bool
    {
        return $this->status === OfferStatus::Approved->value && $this->suppliedCount < $this->volume;
    }

    public function getDecidedBy(): ?string
    {
        return $this->decidedBy;
    }

    public function getDecidedAt(): ?DateTimeInterface
    {
        return $this->decidedAt;
    }

    public function getDecisionNote(): string
    {
        return $this->decisionNote;
    }

    public function getRequestedVolume(): int
    {
        return $this->requestedVolume ?? $this->volume;
    }

    public function isPending(): bool
    {
        return $this->status === OfferStatus::Pending->value;
    }

    public function canUndo(): bool
    {
        return !$this->isPending() && $this->suppliedCount === 0 && $this->decidedAt !== null;
    }

    public function approve(DateTimeInterface $at, string $by = '', string $note = '', ?int $volume = null): void
    {
        $this->requirePending();
        if ($volume !== null) {
            if ($volume < 1 || $volume > $this->volume) {
                throw new InvalidArgumentException('Cap per day must be from 1 to ' . $this->volume);
            }
            if ($volume !== $this->volume) {
                $this->requestedVolume = $this->volume;
                $this->volume = $volume;
            }
        }
        $this->settle(OfferStatus::Approved, $at, $by, $note);
    }

    public function reject(DateTimeInterface $at, string $by = '', string $note = ''): void
    {
        $this->requirePending();
        $this->settle(OfferStatus::Rejected, $at, $by, $note);
    }

    public function cancel(DateTimeInterface $at): void
    {
        if ($this->status !== OfferStatus::Pending->value && !$this->hasRoom()) {
            throw new DomainException('This offer is already closed');
        }
        $this->status = OfferStatus::Cancelled->value;
        $this->updatedAt = $at;
    }

    public function undo(DateTimeInterface $at): void
    {
        if (!$this->canUndo()) {
            throw new DomainException('This decision can no longer be undone');
        }
        if ($this->requestedVolume !== null) {
            $this->volume = $this->requestedVolume;
            $this->requestedVolume = null;
        }
        $this->status = OfferStatus::Pending->value;
        $this->decidedBy = null;
        $this->decidedAt = null;
        $this->decisionNote = '';
        $this->updatedAt = $at;
    }

    private function requirePending(): void
    {
        if (!$this->isPending()) {
            throw new DomainException('Offer is not pending');
        }
    }

    private function settle(OfferStatus $status, DateTimeInterface $at, string $by, string $note): void
    {
        $this->status = $status->value;
        $this->decidedBy = $by === '' ? null : $by;
        $this->decidedAt = $at;
        $this->decisionNote = mb_substr(trim($note), 0, 500);
        $this->updatedAt = $at;
    }

    /**
     * Day-end close: pending applications die as rejected; approved day caps finish
     * even if volume was not fully supplied. Stock offers never expire this way.
     */
    public function expire(DateTimeInterface $at): void
    {
        if ($this->stock) {
            throw new DomainException('Stock offers do not expire by day');
        }
        if ($this->status === OfferStatus::Pending->value) {
            $this->status = OfferStatus::Rejected->value;
        } elseif ($this->status === OfferStatus::Approved->value) {
            $this->status = OfferStatus::Finished->value;
        } else {
            throw new DomainException('Offer cannot expire from this status');
        }
        $this->updatedAt = $at;
    }

    public function trySupply(DateTimeInterface $at): bool
    {
        if (!$this->hasRoom()) {
            return false;
        }
        $this->suppliedCount++;
        if ($this->suppliedCount >= $this->volume) {
            $this->status = OfferStatus::Finished->value;
        }
        $this->updatedAt = $at;

        return true;
    }
}
