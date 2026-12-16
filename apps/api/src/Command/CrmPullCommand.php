<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Crm\CrmAdapterRepository;
use App\Context\Crm\CrmConnectionRepository;
use App\Context\Crm\CrmPuller;
use App\Infrastructure\Heartbeat;
use App\Infrastructure\Kafka\AfterMessage;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand('crm:pull', 'Asks the CRMs which of the pushed leads have deposited and approves them')]
final class CrmPullCommand extends Command
{
    use Heartbeat;

    public function __construct(
        private readonly CrmConnectionRepository $connections,
        private readonly CrmAdapterRepository $adapters,
        private readonly CrmPuller $puller,
        private readonly EventDispatcherInterface $events,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Run one round and stop');
        $this->addOption('every', null, InputOption::VALUE_REQUIRED, 'Seconds between rounds', (string) ($_ENV['RIDER_CRM_PULL_EVERY'] ?? 600));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $every = max(10, (int) $input->getOption('every'));
        $output->writeln('Checking CRMs for deposits every ' . $every . ' s');
        while (true) {
            $this->beat();
            $round = microtime(true);
            foreach ($this->connections->findActive() as $connection) {
                $adapter = $this->adapters->findById($connection->getAdapterId());
                if ($adapter === null || !$this->puller->polls($connection, $adapter)) {
                    continue;
                }
                try {
                    $result = $this->puller->run($connection, false);
                    $output->writeln(sprintf('%s: %s%s', $connection->getName(), $result->summary(), $result->error === '' ? '' : ' [' . $result->error . ']'));
                } catch (Throwable $exception) {
                    $output->writeln($connection->getName() . ' failed: ' . $exception->getMessage());
                }
            }
            // A round is this worker's unit of work, as a message is for a consumer: edits made while it sleeps must be read afresh.
            $this->events->dispatch(new AfterMessage());
            if ($input->getOption('once')) {
                return Command::SUCCESS;
            }
            $rest = $every - (microtime(true) - $round);
            if ($rest > 0) {
                usleep((int) ($rest * 1_000_000));
            }
        }
    }
}
