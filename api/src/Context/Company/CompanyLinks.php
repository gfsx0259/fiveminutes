<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;

use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Organization\OrganizationRepository;

use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DomainException;

final readonly class CompanyLinks
{
    public function __construct(
        private CompanyCheckRepository $checks,
        private CompanyStages $stages,
        private PipelineStore $pipelines,
        private OrganizationRepository $organizations,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    public function link(Company $company, User $account): void
    {
        $frontId = $company->getId();
        $company->link($account->getId(), $this->clock);
        $next = $company->getStage() === PipelineStore::INVITED
            ? $this->pipelines->after($company->getOrganizationId(), $company->getRole(), PipelineStore::INVITED)
            : null;
        $organization = $this->organizations->findById($company->getOrganizationId()) ?? throw new DomainException('Organization not found');
        $before = $this->pipelines->title($organization, $company->getRole(), $company->getStage());
        if ($next !== null) {
            $this->stages->move($company, $next, 'System', 'The owner signed up');
        }
        $this->entityManager->persist($company);
        foreach ($this->checks->findByOrganization($company->getOrganizationId()) as $check) {
            if ($check->involves($frontId)) {
                $check->replaceId($frontId, $account->getId());
                $this->entityManager->persist($check);
            }
        }
        $this->journal->system(
            $company->getOrganizationId(),
            EventCategory::Accounts,
            sprintf('%s signed up with %s', $company->getName(), $account->getEmail()),
            new EventTarget('account', $account->getId(), $company->getName()),
            $next === null ? [] : [['field' => 'Stage', 'from' => $before, 'to' => $this->pipelines->title($organization, $company->getRole(), $next)]],
        );
    }
}
