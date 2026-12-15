<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;

final readonly class PipelineStore
{
    public const string FIRST = 'kyc';
    public const string INVITED = 'invited';
    public const string STALLED = 'stalled';
    public const array FIXED = [self::FIRST, self::INVITED, self::STALLED];

    private const array DEFAULTS = [
        'partner' => [
            ['id' => 'kyc', 'title' => 'KYC', 'hint' => 'Talk to the company, check who they are', 'stallDays' => 5],
            ['id' => 'invited', 'title' => 'Invited', 'hint' => 'Owner account created, waiting for sign-in', 'stallDays' => 3],
            ['id' => 'integration', 'title' => 'CRM connected', 'hint' => 'Connection to their CRM is set up and tested', 'stallDays' => 5],
            ['id' => 'first_order', 'title' => 'First order', 'hint' => 'Topped up and opened the first order', 'stallDays' => 7],
            ['id' => 'active', 'title' => 'Buying', 'hint' => 'Buys leads regularly', 'stallDays' => 0],
            ['id' => 'stalled', 'title' => 'Stopped buying', 'hint' => 'No purchases or no money: bring them back', 'stallDays' => 3],
        ],
        'buyer' => [
            ['id' => 'kyc', 'title' => 'KYC', 'hint' => 'Talk to the affiliate, check who they are', 'stallDays' => 5],
            ['id' => 'invited', 'title' => 'Invited', 'hint' => 'Owner account created, waiting for sign-in', 'stallDays' => 3],
            ['id' => 'api', 'title' => 'API connected', 'hint' => 'Has the key and sent test leads', 'stallDays' => 5],
            ['id' => 'first_traffic', 'title' => 'First traffic', 'hint' => 'First cap approved, real leads coming', 'stallDays' => 7],
            ['id' => 'active', 'title' => 'Sending traffic', 'hint' => 'Sends leads every day', 'stallDays' => 0],
            ['id' => 'stalled', 'title' => 'Stopped sending', 'hint' => 'No leads for a day or more: find out why', 'stallDays' => 2],
        ],
    ];

    public function __construct(
        private OrganizationRepository $organizations,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array{partner: list<array{id: string, title: string, hint: string, stallDays: int}>, buyer: list<array{id: string, title: string, hint: string, stallDays: int}>}
     */
    public function all(Organization $organization): array
    {
        return [
            UserRole::Partner->value => $this->stages($organization, UserRole::Partner),
            UserRole::Buyer->value => $this->stages($organization, UserRole::Buyer),
        ];
    }

    /**
     * @return list<array{id: string, title: string, hint: string, stallDays: int}>
     */
    public function stages(Organization $organization, UserRole $role): array
    {
        $own = $organization->getPipelines()[$role->value] ?? [];

        return $own === [] ? self::DEFAULTS[$role->value] : $own;
    }

    /**
     * @param list<array{id: string, title: string, hint: string, stallDays: int}> $stages an empty list brings the defaults back
     */
    public function replace(Organization $organization, UserRole $role, array $stages): void
    {
        $pipelines = $organization->getPipelines();
        $pipelines[$role->value] = $stages === [] ? [] : $stages;
        $organization->setPipelines($pipelines, $this->clock);
        $this->entityManager->persist($organization);
    }

    public function after(string $organizationId, UserRole $role, string $stage): ?string
    {
        $organization = $this->organizations->findById($organizationId) ?? throw new DomainException('Organization not found');
        $ids = array_column($this->stages($organization, $role), 'id');
        $at = array_search($stage, $ids, true);

        return $at === false ? null : ($ids[$at + 1] ?? null);
    }

    public function title(Organization $organization, UserRole $role, string $stage): string
    {
        foreach ($this->stages($organization, $role) as $item) {
            if ($item['id'] === $stage) {
                return $item['title'];
            }
        }

        return $stage;
    }

    /**
     * @param list<string> $passed
     */
    public function opens(Organization $organization, UserRole $role, array $passed, string $stage): bool
    {
        if ($stage === self::STALLED) {
            return true;
        }
        $order = $this->order($organization, $role);
        $at = array_search($stage, $order, true);

        return $at !== false && $at <= $this->reached($order, $passed) + 1;
    }

    /**
     * @param list<string> $passed
     */
    public function upcoming(Organization $organization, UserRole $role, array $passed): ?string
    {
        $order = $this->order($organization, $role);

        return $order[$this->reached($order, $passed) + 1] ?? null;
    }

    /**
     * @return list<string>
     */
    private function order(Organization $organization, UserRole $role): array
    {
        return array_values(array_diff(array_column($this->stages($organization, $role), 'id'), [self::STALLED]));
    }

    /**
     * @param list<string> $order
     * @param list<string> $passed
     */
    private function reached(array $order, array $passed): int
    {
        $places = array_keys(array_intersect($order, $passed));

        return $places === [] ? -1 : max($places);
    }

    public function knows(Organization $organization, UserRole $role, string $stage): bool
    {
        return in_array($stage, array_column($this->stages($organization, $role), 'id'), true);
    }
}
