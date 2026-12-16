<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;

final readonly class PipelineDesk
{
    public function __construct(
        private FullAccess $access,
        private OrganizationRepository $organizations,
        private CompanyRepository $companies,
        private CompanyStages $stages,
        private PipelineStore $pipelines,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @param list<array{id: string, title: string, hint: string, stallDays: int}> $stages an empty list brings the defaults back
     */
    public function replace(User $admin, string $role, array $stages): void
    {
        $this->access->require($admin);
        $kind = UserRole::tryFrom($role);
        if ($kind === null || $kind === UserRole::Admin) {
            throw new InvalidArgumentException('Role must be partner or buyer');
        }
        $organization = $this->organizations->findById($admin->getOrganizationId()) ?? throw new DomainException('Organization not found');
        $stages = array_map(static fn (array $stage): array => [
            'id' => strtolower(trim($stage['id'])),
            'title' => trim($stage['title']),
            'hint' => trim($stage['hint']),
            'stallDays' => $stage['stallDays'],
        ], $stages);
        $ids = array_column($stages, 'id');
        if ($stages !== []) {
            if (count(array_unique($ids)) !== count($ids)) {
                throw new InvalidArgumentException('Every stage needs its own id');
            }
            foreach (PipelineStore::FIXED as $fixed) {
                if (!in_array($fixed, $ids, true)) {
                    throw new InvalidArgumentException(sprintf('The "%s" stage cannot be removed', $fixed));
                }
            }
        }
        $before = array_column($this->pipelines->stages($organization, $kind), 'title');

        $this->pipelines->replace($organization, $kind, $stages);
        $keep = array_column($this->pipelines->stages($organization, $kind), 'id');
        $moved = 0;
        foreach ($this->companies->findByOrganization($organization->getId()) as $company) {
            if ($company->getRole() === $kind && !in_array($company->getStage(), $keep, true)) {
                $this->stages->move($company, PipelineStore::FIRST, $admin->getEmail(), 'The stage was removed from the pipeline');
                $moved++;
            }
        }
        $after = array_column($this->pipelines->stages($organization, $kind), 'title');
        $this->journal->record(
            $admin,
            EventCategory::Settings,
            sprintf(
                '%s the %s pipeline%s',
                $stages === [] ? 'Reset' : 'Changed',
                $kind === UserRole::Partner ? 'partner' : 'affiliate',
                $moved === 0 ? '' : sprintf(', %d %s went back to KYC', $moved, $moved === 1 ? 'company' : 'companies'),
            ),
            null,
            [['field' => 'Stages', 'from' => implode(' › ', $before), 'to' => implode(' › ', $after)]],
        );
        $this->entityManager->run();
    }
}
