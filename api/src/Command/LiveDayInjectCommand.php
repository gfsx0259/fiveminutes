<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\LiveDayInjectRunner;
use App\Context\Lead\SaleBook;
use App\Context\Market\OrderExpiry;
use App\Infrastructure\Heartbeat;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('live-day:inject', 'Publishes scheduled live shelf leads into day orders and finishes the orders whose day is over')]
final class LiveDayInjectCommand extends Command
{
    use Heartbeat;

    private const int CHORES_EVERY_SECONDS = 60;

    public function __construct(
        private readonly LiveDayInjectRunner $runner,
        private readonly OrderExpiry $expiry,
        private readonly SaleBook $sales,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Live day inject');
        $choresAt = 0;
        while (true) {
            $this->beat();
            $count = $this->runner->publishDue();
            if ($count > 0) {
                $output->writeln(sprintf('Published %d live lead(s)', $count));
            }
            if (time() >= $choresAt) {
                $this->chores($output);
                $choresAt = time() + self::CHORES_EVERY_SECONDS;
            }
            usleep(200_000);
        }
    }

    private function chores(OutputInterface $output): void
    {
        $finished = $this->expiry->finishOver();
        if ($finished > 0) {
            $output->writeln(sprintf('Finished %d day order(s) whose day is over', $finished));
        }
        $announced = $this->sales->announceForgotten();
        if ($announced > 0) {
            $output->writeln(sprintf('Announced %d interrupted sale(s)', $announced));
        }
    }
}
