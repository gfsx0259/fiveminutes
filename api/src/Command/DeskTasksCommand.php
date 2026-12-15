<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Organization\OrganizationRepository;
use App\Context\Task\TaskSync;
use App\Infrastructure\Heartbeat;
use Cycle\ORM\ORMInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('desk:tasks', 'Turns alerts into tasks of managers and closes the solved ones')]
final class DeskTasksCommand extends Command
{
    use Heartbeat;

    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly TaskSync $sync,
        private readonly ORMInterface $orm,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Check every organization once and exit');
        $this->addOption('every', null, InputOption::VALUE_REQUIRED, 'Seconds between checks', '30');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Desk tasks');
        $pause = max(5, (int) $input->getOption('every'));
        do {
            $this->beat();
            $this->orm->getHeap()->clean();
            foreach ($this->organizations->findAll() as $organization) {
                $created = $this->sync->run($organization->getId());
                if ($created > 0) {
                    $output->writeln(sprintf('%s: %d new task(s)', $organization->getApex(), $created));
                }
            }
            if ($input->getOption('once')) {
                return Command::SUCCESS;
            }
            sleep($pause);
        } while (true);
    }
}
