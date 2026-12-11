<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Clock;
use App\Value\MetaMap;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

final readonly class Lead
{
    private string $uuid;
    private string $organizationId;
    private string $buyerId;
    private ?string $sellerId;
    private ?string $orderId;
    private string $email;
    private string $phone;
    private string $firstName;
    private string $lastName;
    private string $country;
    private string $trafficSource;
    private string $age;
    private string $gender;
    private string $ip;
    private string $vertical;
    private string $uniqId;
    private string $status;
    private bool $isDelivered;
    private bool $deliveryError;
    private string $clientStatus;
    private bool $clientDeposit;
    private bool $clientRejected;
    private ?string $presetId;
    /** @var array<string, string> */
    private array $meta;
    private bool $isTest;
    private ?string $teamId;

    public function __construct(
        string $uuid,
        string $organizationId,
        string $buyerId,
        ?string $sellerId,
        ?string $orderId,
        string $email,
        string $phone,
        string $firstName,
        string $lastName,
        string $country,
        string $trafficSource,
        string $age,
        string $gender,
        string $ip,
        string $vertical,
        string $uniqId,
        LeadStatus $status,
        private int $priceCents,
        private DateTimeInterface $createdAt,
        private DateTimeInterface $updatedAt,
        private ?DateTimeInterface $soldAt = null,
        bool $isDelivered = false,
        bool $deliveryError = false,
        string $clientStatus = '',
        bool $clientDeposit = false,
        bool $clientRejected = false,
        ?string $presetId = null,
        array $meta = [],
        bool $isTest = false,
        ?string $teamId = null,
    ) {
        $this->uuid = $this->requireId($uuid, 'Lead uuid is empty');
        $this->organizationId = $this->requireId($organizationId, 'Organization id is empty');
        $this->buyerId = $this->requireId($buyerId, 'Buyer id is empty');
        $this->sellerId = $this->optionalId($sellerId);
        $this->orderId = $this->optionalId($orderId);
        $this->email = trim($email);
        $this->phone = trim($phone);
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->country = trim($country);
        $this->trafficSource = trim($trafficSource);
        $this->age = trim($age);
        $this->gender = trim($gender);
        $this->ip = trim($ip);
        $this->vertical = strtolower(trim($vertical));
        $uniqId = trim($uniqId);
        if ($uniqId === '') {
            throw new InvalidArgumentException('Uniq id is empty');
        }
        $this->uniqId = $uniqId;
        $this->status = $status->value;
        if ($this->priceCents < 0) {
            throw new InvalidArgumentException('Price must be zero or positive');
        }
        $this->isDelivered = $isDelivered;
        $this->deliveryError = $deliveryError;
        $this->clientStatus = trim($clientStatus);
        $this->clientDeposit = $clientDeposit;
        $this->clientRejected = $clientRejected;
        $this->presetId = $this->optionalId($presetId);
        $this->meta = MetaMap::from($meta)->pairs();
        $this->isTest = $isTest;
        $this->teamId = $this->optionalId($teamId);
    }

    public function sell(string $sellerId, string $orderId, int $priceCents, DateTimeImmutable $at): self
    {
        return $this->copy($sellerId, $orderId, LeadStatus::Sold, $priceCents, $at, $at);
    }

    public function hold(DateTimeImmutable $at): self
    {
        return $this->copy(null, null, LeadStatus::InStock, 0, null, $at);
    }

    public function expire(DateTimeImmutable $at): self
    {
        return $this->copy($this->sellerId, $this->orderId, LeadStatus::Expired, $this->priceCents, $this->soldAt, $at);
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getBuyerId(): string
    {
        return $this->buyerId;
    }

    public function getSellerId(): ?string
    {
        return $this->sellerId;
    }

    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getTrafficSource(): string
    {
        return $this->trafficSource;
    }

    public function getAge(): string
    {
        return $this->age;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function getVertical(): string
    {
        return $this->vertical;
    }

    public function getUniqId(): string
    {
        return $this->uniqId;
    }

    public function getStatus(): LeadStatus
    {
        return LeadStatus::from($this->status);
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function getSoldAt(): ?DateTimeInterface
    {
        return $this->soldAt;
    }

    public function isDelivered(): bool
    {
        return $this->isDelivered;
    }

    public function hasDeliveryError(): bool
    {
        return $this->deliveryError;
    }

    public function getClientStatus(): string
    {
        return $this->clientStatus;
    }

    public function hasClientDeposit(): bool
    {
        return $this->clientDeposit;
    }

    public function isClientRejected(): bool
    {
        return $this->clientRejected;
    }

    public function withStatus(LeadStatus $status, Clock $clock): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $status,
            $this->priceCents,
            $this->createdAt,
            $clock->now(),
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    public function withCreatedAt(DateTimeInterface $createdAt, DateTimeInterface $updatedAt): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $createdAt,
            $updatedAt,
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    /**
     * What the CRM last said about the client. An empty status keeps the previous label.
     * A deposit, once seen, stays.
     */
    public function withClientReport(string $clientStatus, bool $clientDeposit, Clock $clock): self
    {
        $clientStatus = trim($clientStatus);

        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $clock->now(),
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $clientStatus !== '' ? $clientStatus : $this->clientStatus,
            $this->clientDeposit || $clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    public function withPartnerDelivery(
        bool $isDelivered,
        bool $deliveryError,
        string $clientStatus,
        bool $clientDeposit,
        Clock $clock,
    ): self {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $clock->now(),
            $this->soldAt,
            $isDelivered,
            $deliveryError,
            $clientStatus,
            $clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    /** Mark partner/CRM push outcome without changing placement status. */
    public function withDelivered(bool $delivered, bool $deliveryError, Clock $clock): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $clock->now(),
            $this->soldAt,
            $delivered || $this->isDelivered,
            $deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    /** Partner rejected the lead (or asked for it again with false); placement stays sold. */
    public function withClientRejected(bool $rejected, Clock $clock): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $clock->now(),
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $rejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    public function withPreset(?string $presetId): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $this->updatedAt,
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    /**
     * @param array<string, string> $meta
     */
    public function withMeta(array $meta): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $this->updatedAt,
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $meta,
            $this->isTest,
            $this->teamId,
        );
    }

    private function copy(
        ?string $sellerId,
        ?string $orderId,
        LeadStatus $status,
        int $priceCents,
        ?DateTimeInterface $soldAt,
        DateTimeInterface $updatedAt,
    ): self {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $sellerId,
            $orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $status,
            $priceCents,
            $this->createdAt,
            $updatedAt,
            $soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $this->teamId,
        );
    }

    /**
     * A test lead proves the integration: it is stored and shown to its buyer, and never sold, shelved or counted.
     */
    public function withTest(bool $isTest): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $this->updatedAt,
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $isTest,
            $this->teamId,
        );
    }

    public function isTest(): bool
    {
        return $this->isTest;
    }

    public function withTeam(?string $teamId): self
    {
        return new self(
            $this->uuid,
            $this->organizationId,
            $this->buyerId,
            $this->sellerId,
            $this->orderId,
            $this->email,
            $this->phone,
            $this->firstName,
            $this->lastName,
            $this->country,
            $this->trafficSource,
            $this->age,
            $this->gender,
            $this->ip,
            $this->vertical,
            $this->uniqId,
            $this->getStatus(),
            $this->priceCents,
            $this->createdAt,
            $this->updatedAt,
            $this->soldAt,
            $this->isDelivered,
            $this->deliveryError,
            $this->clientStatus,
            $this->clientDeposit,
            $this->clientRejected,
            $this->presetId,
            $this->meta,
            $this->isTest,
            $teamId,
        );
    }

    public function getTeamId(): ?string
    {
        return $this->teamId;
    }

    public function getPresetId(): ?string
    {
        return $this->presetId;
    }

    /**
     * @return array<string, string>
     */
    public function getMeta(): array
    {
        return $this->meta;
    }

    public function metaToken(): string
    {
        return MetaMap::from($this->meta)->canonical();
    }

    private function requireId(string $value, string $message): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new InvalidArgumentException($message);
        }

        return $value;
    }

    private function optionalId(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
