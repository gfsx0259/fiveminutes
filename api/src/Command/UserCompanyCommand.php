<?php

declare(strict_types=1);

namespace App\Command;

use App\Clock;
use App\Context\Company\CompanyRepository;
use App\Context\User\UserRepository;
use Cycle\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('user:company', 'Names the company of a partner or a buyer account')]
final class UserCompanyCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CompanyRepository $companies,
        private readonly EntityManagerInterface $entityManager,
        private readonly Clock $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Account email');
        $this->addArgument('name', InputArgument::REQUIRED, 'Company name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = (string) $input->getArgument('email');
        $account = $this->users->findByEmail($email);
        $company = $account === null ? null : $this->companies->findByAccount($account->getId());
        if ($company === null) {
            $output->writeln('No partner or buyer account with the email ' . $email);

            return Command::FAILURE;
        }

        $company->rename((string) $input->getArgument('name'), $this->clock);
        $this->entityManager->persist($company)->run();
        $output->writeln($email . ': ' . $company->getName());

        return Command::SUCCESS;
    }
}
