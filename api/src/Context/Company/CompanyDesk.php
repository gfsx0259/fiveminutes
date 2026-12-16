<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\Invitation;
use App\Context\User\InviteRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Value\Email;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class CompanyDesk
{
    public const string START_KYC = 'kyc';
    public const string START_ACCOUNT = 'account';
    private const int MAX_MARKUP = 50;

    public function __construct(
        private AdminGate $gate,
        private CompanyLookup $lookup,
        private CompanyAudit $audit,
        private CompanyFactory $factory,
        private CompanyRepository $companies,
        private CompanyStages $stages,
        private StageMoveRepository $moves,
        private CompanyAgreementRepository $agreements,
        private PipelineStore $pipelines,
        private ManagerRoster $managers,
        private OrganizationRepository $organizations,
        private UserRepository $users,
        private InviteRepository $invites,
        private Invitation $invitation,
        private OwnerInvites $owners,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function create(User $admin, string $role, string $name, string $email, string $telegram, string $manager, string $note, string $start): string
    {
        $this->access($admin);
        $kind = UserRole::tryFrom($role);
        if ($kind === null || $kind === UserRole::Admin) {
            throw new InvalidArgumentException('Role must be partner or buyer');
        }
        $email = (new Email($email))->toString();
        $this->requireFreeEmail($admin, $email);
        $organization = $this->organization($admin);

        $company = $this->factory->create($admin->getOrganizationId(), $kind, $name, $email, $start === self::START_ACCOUNT ? PipelineStore::INVITED : PipelineStore::FIRST);
        $company->reach($telegram, $this->clock);
        $company->annotate($note, $this->clock);
        $company->assign($this->managerId($admin, $manager), $this->clock);
        $invite = null;
        if ($start === self::START_ACCOUNT) {
            $invite = $this->invitation->open($organization, $email, $kind);
            $company->invite($invite->getId(), $admin->getEmail(), $this->clock);
        }
        $this->stages->trace($company, $admin->getEmail(), $start === self::START_ACCOUNT ? 'Owner invited' : 'Company added');
        $this->audit->record(
            $admin,
            $company,
            EventCategory::Accounts,
            $start === self::START_ACCOUNT
                ? sprintf('Created the owner account for %s (%s)', $company->getName(), $email)
                : sprintf('Added %s to the pipeline in KYC', $company->getName()),
        );
        $this->entityManager->run();
        if ($invite !== null) {
            $this->owners->send($admin->getOrganizationId(), $email, $kind, '', $admin->getEmail());
        }

        return $this->lookup->frontId($company);
    }

    public function invite(User $admin, string $id): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        if ($company->getAccountId() !== null) {
            throw new DomainException('This company already has an account');
        }
        $existing = $company->getInviteId() === null ? null : $this->invites->findInOrganization($admin->getOrganizationId(), $company->getInviteId());
        if ($existing !== null && $existing->isActive()) {
            $this->audit->record($admin, $company, EventCategory::Accounts, sprintf('Sent the invitation to %s again', $company->getEmail()));
            $this->entityManager->run();
            $this->owners->send($admin->getOrganizationId(), $company->getEmail(), $company->getRole(), '', $admin->getEmail());

            return $this->lookup->frontId($company);
        }
        if ($this->users->findByEmail($company->getEmail()) !== null) {
            throw new DomainException('This e-mail already belongs to an account');
        }
        $invite = $this->invitation->open($this->organization($admin), $company->getEmail(), $company->getRole());
        $company->invite($invite->getId(), $admin->getEmail(), $this->clock);
        $this->stages->move($company, PipelineStore::INVITED, $admin->getEmail(), 'Owner invited');
        $this->audit->record(
            $admin,
            $company,
            EventCategory::Accounts,
            sprintf('Created the owner account for %s (%s)', $company->getName(), $company->getEmail()),
        );
        $this->entityManager->run();
        $this->owners->send($admin->getOrganizationId(), $company->getEmail(), $company->getRole(), '', $admin->getEmail());

        return $this->lookup->frontId($company);
    }

    /**
     * @param list<string>|null $geos
     * @param list<string>|null $verticals
     * @param float|string|null $markupPercent the word "keep" leaves the fee as it is, null resets it to the default
     * @param float|string|null $discountPercent the word "keep" leaves the partner discount, null means no discount
     */
    public function change(User $admin, string $id, ?string $name, ?string $telegram, ?string $manager, ?string $note, ?array $geos, ?array $verticals, float|string|null $markupPercent, float|string|null $discountPercent = 'keep'): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        $organization = $this->organization($admin);

        if ($name !== null && trim($name) !== '' && trim($name) !== $company->getName()) {
            $before = $company->getName();
            $company->rename($name, $this->clock);
            $this->audit->record($admin, $company, EventCategory::Accounts, 'Renamed the company', [['field' => 'Name', 'from' => $before, 'to' => $company->getName()]]);
        }
        if ($telegram !== null && trim($telegram) !== $company->getTelegram()) {
            $before = $company->getTelegram();
            $company->reach($telegram, $this->clock);
            $this->audit->record($admin, $company, EventCategory::Accounts, 'Changed the Telegram contact', [['field' => 'Telegram', 'from' => $before === '' ? 'None' : $before, 'to' => $company->getTelegram() === '' ? 'None' : $company->getTelegram()]]);
        }
        if ($manager !== null) {
            $managerId = $this->managerId($admin, $manager);
            if ($managerId !== $company->getManagerId()) {
                $before = $this->managerName($admin, $company->getManagerId());
                $company->assign($managerId, $this->clock);
                $this->audit->record($admin, $company, EventCategory::Accounts, 'Changed the responsible manager', [['field' => 'Manager', 'from' => $before, 'to' => $this->managerName($admin, $managerId)]]);
            }
        }
        if ($note !== null && trim($note) !== $company->getNote()) {
            $company->annotate($note, $this->clock);
            $this->audit->record($admin, $company, EventCategory::Accounts, 'Updated the internal note');
        }
        if ($geos !== null) {
            $geos = $this->tidy($geos);
            if ($geos !== $company->getGeos()) {
                $before = $company->getGeos();
                $company->accept($geos, $company->getVerticals(), $this->clock);
                $this->audit->record($admin, $company, EventCategory::Accounts, 'Changed the accepted countries', [['field' => 'Countries', 'from' => $this->list($before), 'to' => $this->list($geos)]]);
            }
        }
        if ($verticals !== null) {
            $verticals = $this->tidy($verticals);
            if ($verticals !== $company->getVerticals()) {
                $before = $company->getVerticals();
                $company->accept($company->getGeos(), $verticals, $this->clock);
                $this->audit->record($admin, $company, EventCategory::Accounts, 'Changed the accepted verticals', [['field' => 'Verticals', 'from' => $this->list($before), 'to' => $this->list($verticals)]]);
            }
        }
        if ($markupPercent !== 'keep') {
            $percent = $markupPercent === null ? null : $this->markup($markupPercent);
            if ($percent !== $company->getMarkupPercent()) {
                $default = $organization->getMarkupPercent();
                $show = static fn (?float $value): string => $value === null ? sprintf('Default (%d%%)', $default) : rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') . '%';
                $before = $company->getMarkupPercent();
                $company->charge($percent, $this->clock);
                $this->audit->record(
                    $admin,
                    $company,
                    EventCategory::Accounts,
                    $percent === null ? 'Reset the platform fee to default' : 'Set a custom platform fee',
                    [['field' => 'Platform fee', 'from' => $show($before), 'to' => $show($percent)]],
                );
            }
        }
        if ($discountPercent !== 'keep' && $company->getRole() === UserRole::Partner) {
            $percent = $discountPercent === null ? null : $this->markup($discountPercent, 'discount');
            if ($percent !== $company->getDiscountPercent()) {
                $show = static fn (?float $value): string => $value === null || $value === 0.0 ? 'None (0%)' : rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') . '%';
                $before = $company->getDiscountPercent();
                $company->discount($percent, $this->clock);
                $this->audit->record(
                    $admin,
                    $company,
                    EventCategory::Accounts,
                    $percent === null || $percent === 0.0 ? 'Reset the partner discount' : 'Set a partner discount',
                    [['field' => 'Partner discount', 'from' => $show($before), 'to' => $show($percent)]],
                );
            }
        }
        $this->entityManager->persist($company);
        $this->entityManager->run();

        return $this->lookup->frontId($company);
    }

    public function move(User $admin, string $id, string $stage, string $note): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        $organization = $this->organization($admin);
        if (!$this->pipelines->knows($organization, $company->getRole(), $stage)) {
            throw new InvalidArgumentException('This stage is not in the pipeline');
        }
        $note = trim($note);
        if ($stage === PipelineStore::STALLED && $note === '') {
            throw new InvalidArgumentException('Say why the company stopped');
        }
        $before = $company->getStage();
        $this->requireOrder($organization, $company, $stage);
        if ($this->stages->move($company, $stage, $admin->getEmail(), $note)) {
            $title = $this->pipelines->title($organization, $company->getRole(), $stage);
            $this->audit->record(
                $admin,
                $company,
                EventCategory::Accounts,
                $note === '' ? sprintf('Moved to %s', $title) : sprintf('Moved to %s: %s', $title, $note),
                [['field' => 'Stage', 'from' => $this->pipelines->title($organization, $company->getRole(), $before), 'to' => $title]],
            );
            $this->entityManager->run();
        }

        return $this->lookup->frontId($company);
    }

    private function requireOrder(Organization $organization, Company $company, string $stage): void
    {
        $passed = [
            $company->getStage(),
            ...$this->moves->findByCompanies([$company->getId()])->map(static fn (StageMove $move): string => $move->getStage())->toArray(),
        ];
        if ($this->pipelines->opens($organization, $company->getRole(), $passed, $stage)) {
            return;
        }
        $next = $this->pipelines->upcoming($organization, $company->getRole(), $passed);

        throw new InvalidArgumentException('Stages go in order' . ($next === null ? '' : ': the next one is ' . $this->pipelines->title($organization, $company->getRole(), $next)));
    }

    public function agree(User $admin, string $id, string $text): string
    {
        $this->access($admin);
        $company = $this->lookup->company($admin, $id);
        $text = trim($text);
        if ($text === '') {
            throw new InvalidArgumentException('Write the agreement first');
        }
        $this->entityManager->persist(new CompanyAgreement($this->uuids->uuid4()->toString(), $company->getId(), $text, $admin->getEmail(), $this->clock->now()));
        $this->audit->record($admin, $company, EventCategory::Accounts, 'Added an agreement note');
        $this->entityManager->run();

        return $this->lookup->frontId($company);
    }

    private function access(User $admin): void
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
    }

    private function organization(User $admin): Organization
    {
        return $this->organizations->findById($admin->getOrganizationId()) ?? throw new DomainException('Organization not found');
    }

    private function requireFreeEmail(User $admin, string $email): void
    {
        $found = $this->companies->findByEmail($admin->getOrganizationId(), $email);
        if ($found !== null) {
            throw new DomainException(sprintf('A company with the e-mail %s already exists: %s', $email, $found->getName()));
        }
        if ($this->users->findByEmail($email) !== null || $this->invites->findByEmail($email) !== null) {
            throw new DomainException(sprintf('The e-mail %s already belongs to an account or an invitation', $email));
        }
    }

    private function managerId(User $admin, string $email): ?string
    {
        if (trim($email) === '') {
            return null;
        }
        $manager = $this->managers->adminByEmail($admin->getOrganizationId(), strtolower(trim($email)));

        return $manager?->getId() ?? throw new InvalidArgumentException('This manager does not exist');
    }

    private function managerName(User $admin, ?string $managerId): string
    {
        $manager = $managerId === null ? null : $this->users->findByPK($managerId);

        return $manager instanceof User ? $this->managers->nameOf($manager->getName(), $manager->getEmail()) : 'Nobody';
    }

    private function markup(float|string $value, string $name = 'fee'): float
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException(sprintf('The %s must be a number', $name));
        }
        $percent = (float) $value;
        if ($percent < 0 || $percent > self::MAX_MARKUP) {
            throw new InvalidArgumentException(sprintf('The %s must be between 0 and 50 percent', $name));
        }
        if (abs($percent * 10 - round($percent * 10)) > 1e-9) {
            throw new InvalidArgumentException(sprintf('The %s can have one decimal at most', $name));
        }

        return round($percent, 1);
    }

    /**
     * @param list<string> $items
     * @return list<string>
     */
    private function tidy(array $items): array
    {
        $items = array_map(static fn (string $item): string => trim($item), $items);
        $items = array_values(array_unique(array_filter($items, static fn (string $item): bool => $item !== '')));
        sort($items);

        return $items;
    }

    /**
     * @param list<string> $items
     */
    private function list(array $items): string
    {
        return $items === [] ? 'None' : implode(', ', $items);
    }
}
