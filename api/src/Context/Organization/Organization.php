<?php

declare(strict_types=1);

namespace App\Context\Organization;

use App\Clock;
use App\Context\Market\RotationAxes;
use App\Context\Market\ShelfAgePolicy;
use App\Value\Apex;
use App\Value\Balance;
use App\Value\Money;
use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;

#[Entity(repository: OrganizationRepository::class, table: 'organizations')]
class Organization
{
    #[Column(type: 'string')]
    private string $name;

    #[Column(type: 'string')]
    private readonly string $apex;

    #[Column(type: 'smallint', name: 'markup_percent')]
    private int $markupPercent;

    #[Column(type: 'integer', typecast: 'int')]
    private int $balance;

    /** @var array<string, mixed> */
    #[Column(type: 'jsonb', name: 'shelf_age_policy', typecast: 'json')]
    private array $shelfAgePolicy;

    /** @var list<string> */
    #[Column(type: 'jsonb', name: 'rotation_axes', typecast: 'json')]
    private array $rotationAxes;

    /** @var array<string, string> */
    #[Column(type: 'jsonb', name: 'funding_details', typecast: 'json')]
    private array $fundingDetails = [];

    /** @var array<string, list<array{id: string, title: string, hint: string, stallDays: int}>> */
    #[Column(type: 'jsonb', typecast: 'json')]
    private array $pipelines = [];

    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        string $name,
        string $apex,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
        int $markupPercent = 10,
        int $balance = 0,
        ?array $shelfAgePolicy = null,
        ?array $rotationAxes = null,
    ) {
        $this->name = $this->requireName($name);
        $this->apex = (new Apex($apex))->toString();
        $this->markupPercent = $this->requireMarkupPercent($markupPercent);
        $this->balance = $balance;
        $this->shelfAgePolicy = ($shelfAgePolicy ?? ShelfAgePolicy::default()->toArray());
        $this->rotationAxes = $this->requireRotationAxes($rotationAxes ?? RotationAxes::default()->toList());
        new Balance($this->balance);
        $this->requireShelfAgePolicy($this->shelfAgePolicy);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getApex(): string
    {
        return $this->apex;
    }

    public function getMarkupPercent(): int
    {
        return $this->markupPercent;
    }

    public function setMarkupPercent(int $percent, Clock $clock): void
    {
        $this->markupPercent = $this->requireMarkupPercent($percent);
        $this->updatedAt = $clock->now();
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    /**
     * @return array<string, string>
     */
    public function getFundingDetails(): array
    {
        return $this->fundingDetails;
    }

    /**
     * @param array<string, string> $details
     */
    public function setFundingDetails(array $details, Clock $clock): void
    {
        $this->fundingDetails = array_filter(array_map('trim', $details), static fn (string $text): bool => $text !== '');
        $this->updatedAt = $clock->now();
    }

    /**
     * @return array<string, list<array{id: string, title: string, hint: string, stallDays: int}>>
     */
    public function getPipelines(): array
    {
        return $this->pipelines;
    }

    /**
     * @param array<string, list<array{id: string, title: string, hint: string, stallDays: int}>> $pipelines
     */
    public function setPipelines(array $pipelines, Clock $clock): void
    {
        $this->pipelines = $pipelines;
        $this->updatedAt = $clock->now();
    }

    public function getBalance(): Balance
    {
        return new Balance($this->balance);
    }

    public function credit(Money $amount, Clock $clock): void
    {
        $this->balance = $this->getBalance()->credit($amount)->cents();
        $this->updatedAt = $clock->now();
    }

    public function debit(Money $amount, Clock $clock): void
    {
        $this->balance = $this->getBalance()->debit($amount)->cents();
        $this->updatedAt = $clock->now();
    }

    public function rename(string $name, Clock $clock): void
    {
        $this->name = $this->requireName($name);
        $this->updatedAt = $clock->now();
    }

    public function getShelfAgePolicy(): ShelfAgePolicy
    {
        if ($this->shelfAgePolicy === []) {
            return ShelfAgePolicy::default();
        }

        return ShelfAgePolicy::fromArray($this->shelfAgePolicy);
    }

    /**
     * @param array<string, mixed> $policy
     */
    public function setShelfAgePolicy(array $policy, Clock $clock): void
    {
        $this->requireShelfAgePolicy($policy);
        $this->shelfAgePolicy = $policy;
        $this->updatedAt = $clock->now();
    }

    /**
     * @return array<string, mixed>
     */
    public function shelfAgePolicyArray(): array
    {
        return $this->getShelfAgePolicy()->toArray();
    }

    public function getRotationAxes(): RotationAxes
    {
        if ($this->rotationAxes === []) {
            return RotationAxes::default();
        }

        return RotationAxes::fromList($this->rotationAxes);
    }

    public function setRotationAxes(RotationAxes $axes, Clock $clock): void
    {
        $this->rotationAxes = $axes->toList();
        $this->updatedAt = $clock->now();
    }

    /**
     * @return list<string>
     */
    public function rotationAxesList(): array
    {
        return $this->getRotationAxes()->toList();
    }

    /**
     * @param list<mixed> $axes
     * @return list<string>
     */
    private function requireRotationAxes(array $axes): array
    {
        return RotationAxes::fromList($axes)->toList();
    }

    /**
     * @param array<string, mixed> $policy
     */
    private function requireShelfAgePolicy(array $policy): void
    {
        ShelfAgePolicy::fromArray($policy);
    }

    private function requireName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Name is empty');
        }

        return $name;
    }

    private function requireMarkupPercent(int $percent): int
    {
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Markup percent must be between 0 and 100');
        }

        return $percent;
    }
}
