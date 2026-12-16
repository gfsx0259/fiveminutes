<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Organization\OrganizationRepository;
use App\Context\User\InviteRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Context\Wallet\FundsKind;
use App\Context\Wallet\FundsRequestRepository;
use App\Context\Wallet\WalletBook;
use DomainException;
use Doctrine\Common\Collections\ArrayCollection;

final readonly class CompanyBook
{
    public function __construct(
        private CompanyRepository $companies,
        private UserRepository $users,
        private InviteRepository $invites,
        private OrganizationRepository $organizations,
        private StageMoveRepository $moves,
        private CompanyAgreementRepository $agreements,
        private CompanyCheckRepository $checks,
        private AccountTraceRepository $traces,
        private FundsRequestRepository $funds,
        private CompanyMembers $members,
        private CompanyIntegration $integration,
        private CompanyReach $reach,
        private CompanyCaps $caps,
        private WalletBook $wallets,
        private ManagerRoster $managers,
        private PipelineStore $pipelines,
        private CompanyOverlaps $overlaps,
        private Millis $millis,
    ) {}

    /**
     * @return array{companies: list<array<string, mixed>>, prospects: list<array<string, mixed>>, pipelines: array<string, mixed>, managers: list<array<string, mixed>>, overlaps: list<CompanyOverlap>, checks: list<array<string, mixed>>}
     */
    public function payload(User $admin): array
    {
        $organizationId = $admin->getOrganizationId();
        $organization = $this->organizations->findById($organizationId) ?? throw new DomainException('Organization not found');
        $companies = $this->companies->findByOrganization($organizationId);

        $users = [];
        foreach ($this->users->findByOrganization($organizationId) as $user) {
            $users[$user->getId()] = $user;
        }
        $invites = [];
        foreach ($this->invites->findActiveByOrganization($organizationId) as $invite) {
            $invites[$invite->getId()] = $invite;
        }
        $accounts = new ArrayCollection(array_values(array_filter(
            $users,
            static fn (User $user): bool => $user->getRole() !== UserRole::Admin,
        )));

        $ids = $companies->map(static fn (Company $company): string => $company->getId())->toArray();
        $history = [];
        foreach ($this->moves->findByCompanies(array_values($ids)) as $move) {
            $history[$move->getCompanyId()][] = [
                'stage' => $move->getStage(),
                'at' => $this->millis->of($move->getCreatedAt()),
                'by' => $move->getMovedBy(),
                'note' => $move->getNote(),
            ];
        }
        $notes = [];
        foreach ($this->agreements->findByCompanies(array_values($ids)) as $agreement) {
            $notes[$agreement->getCompanyId()][] = [
                'id' => $agreement->getId(),
                'at' => $this->millis->of($agreement->getCreatedAt()),
                'by' => $agreement->getCreatedBy(),
                'text' => $agreement->getBody(),
            ];
        }
        $traces = $this->traces->byAccount($organizationId);
        $held = [];
        foreach ($this->funds->pendingOfOrganization($organizationId) as $request) {
            if ($request->getKind() === FundsKind::Withdrawal) {
                $held[$request->getAccountId()] = ($held[$request->getAccountId()] ?? 0) + $request->getAmountCents();
            }
        }

        $team = $this->members->byAccount($organizationId, $accounts);
        $crm = $this->integration->crmByAccount($organizationId);
        $reach = $this->reach->byAccount($organizationId);
        $caps = $this->caps->byAccount($organizationId);
        $wallets = $this->wallets->byAccount($organizationId);

        $cards = [];
        $prospects = [];
        foreach ($companies as $company) {
            $account = $company->getAccountId() === null ? null : ($users[$company->getAccountId()] ?? null);
            $invite = $company->getInviteId() === null ? null : ($invites[$company->getInviteId()] ?? null);
            $manager = $company->getManagerId() === null ? '' : ($users[$company->getManagerId()]?->getEmail() ?? '');
            if ($account === null && $invite === null) {
                $prospects[] = $this->prospect($company, $manager);
                continue;
            }
            $id = $account?->getId() ?? $company->getId();
            $seen = $reach[$id] ?? ['countries' => [], 'verticals' => [], 'trafficSources' => [], 'lastLeadAt' => null];
            $trace = $traces[$id] ?? [];
            $cards[] = [
                'id' => $id,
                'role' => $company->getRole()->value,
                'name' => $company->getName(),
                'email' => $account?->getEmail() ?? $company->getEmail(),
                'status' => $account === null ? 'invited' : $account->getStatus()->value,
                'createdAt' => $this->millis->of($account === null && $company->getStage() === PipelineStore::INVITED ? $company->getStageSince() : $company->getCreatedAt()),
                'balanceCents' => $account?->getBalance()->cents() ?? 0,
                'heldCents' => $held[$id] ?? 0,
                'markupPercent' => $company->getMarkupPercent(),
                'discountPercent' => $company->getDiscountPercent(),
                'countries' => $company->getGeos() !== [] ? $company->getGeos() : $seen['countries'],
                'verticals' => $company->getVerticals() !== [] ? $company->getVerticals() : $seen['verticals'],
                'members' => $team[$id] ?? [$this->members->person($company->getId(), $company->getEmail(), 'Owner', 'Account', null)],
                'notes' => $company->getNote(),
                'crm' => $company->getRole() === UserRole::Partner ? ($crm[$id] ?? null) : null,
                'api' => $this->api($company, $account, $seen['lastLeadAt']),
                'trafficSources' => $seen['trafficSources'],
                'stage' => $company->getStage(),
                'stageSince' => $this->millis->of($company->getStageSince()),
                'manager' => $manager,
                'invitedBy' => $company->getInvitedBy(),
                'telegram' => $company->getTelegram() !== '' ? $company->getTelegram() : ($trace['telegrams'][0] ?? ''),
                'ips' => $trace['ips'] ?? [],
                'wallets' => $wallets[$id] ?? [],
                'agreements' => $notes[$company->getId()] ?? [],
                'caps' => $caps[$id] ?? [],
                'stageHistory' => $history[$company->getId()] ?? [],
            ];
        }

        return [
            'companies' => $cards,
            'prospects' => $prospects,
            'pipelines' => $this->pipelines->all($organization),
            'managers' => $this->managers->payload($organizationId),
            'overlaps' => $this->overlaps->of($organization)->toArray(),
            'checks' => $this->checks->findByOrganization($organizationId)->map(fn (CompanyCheck $check): array => [
                'key' => $check->getPairKey(),
                'note' => $check->getNote(),
                'by' => $check->getCheckedBy(),
                'at' => $this->millis->of($check->getCreatedAt()),
            ])->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function prospect(Company $company, string $manager): array
    {
        return [
            'id' => $company->getId(),
            'role' => $company->getRole()->value,
            'name' => $company->getName(),
            'contact' => $company->getEmail(),
            'telegram' => $company->getTelegram(),
            'stage' => $company->getStage(),
            'stageSince' => $this->millis->of($company->getStageSince()),
            'manager' => $manager,
            'note' => $company->getNote(),
        ];
    }

    /**
     * @return array{keyCreatedAt: int, lastLeadAt: int|null}|null
     */
    private function api(Company $company, ?User $account, ?int $lastLeadAt): ?array
    {
        if ($company->getRole() !== UserRole::Buyer || $account === null || $account->apiKey() === null) {
            return null;
        }
        $issued = $account->apiKeyIssuedAt();

        return [
            'keyCreatedAt' => $issued === null ? $this->millis->of($account->getCreatedAt()) : $this->millis->ofText($issued),
            'lastLeadAt' => $lastLeadAt,
        ];
    }
}
