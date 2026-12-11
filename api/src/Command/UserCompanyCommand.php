<?php

declare(strict_types=1);

namespace App\Command;

use App\Clock;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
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
        if (!$account instanceof User || $account->getRole() === UserRole::Admin) {
            $output->writeln('No partner or buyer account with the email ' . $email);

            return Command::FAILURE;
        }

        $account->putMeta('company', trim((string) $input->getArgument('name')), $this->clock);
        $this->entityManager->persist($account)->run();
        $output->writeln($email . ': ' . $account->company());

        return Command::SUCCESS;
    }
}
