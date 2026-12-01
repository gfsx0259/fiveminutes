<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Organization\OrganizationFactory;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\Invitation;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('dev:org', 'Development fixture. Creates an organization on an apex if missing and opens invites like buyer@x:buyer')]
final class DevOrgCommand extends Command
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly OrganizationFactory $organizationFactory,
        private readonly Invitation $invitation,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('apex', InputArgument::REQUIRED, 'Organization apex, like e2e.io');
        $this->addArgument('invites', InputArgument::IS_ARRAY, 'Invites as email:role, role is buyer, partner or admin');
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Organization name when it has to be created', 'E2E');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apex = (string) $input->getArgument('apex');
        $organization = $this->organizations->findByApex($apex);
        if ($organization === null) {
            $organization = $this->organizationFactory->create((string) $input->getOption('name'), $apex);
            $this->entityManager->persist($organization);
            $this->entityManager->run();
            $output->writeln('organization ' . $apex);
        }

        foreach ((array) $input->getArgument('invites') as $invite) {
            [$email, $role] = array_pad(explode(':', (string) $invite, 2), 2, '');
            $userRole = UserRole::tryFrom($role);
            if ($userRole === null) {
                $output->writeln('unknown role in ' . $invite);

                return Command::INVALID;
            }
            $this->invitation->open($organization, $email, $userRole);
            $output->writeln('invite ' . $email . ' ' . $role);
        }

        return Command::SUCCESS;
    }
}
