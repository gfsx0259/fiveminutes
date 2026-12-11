<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Tree\PoolRebuild;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('order:pool', 'Rebuilds the Redis pool of open orders from the database')]
final class OrderPoolCommand extends Command
{
    public function __construct(private readonly PoolRebuild $rebuild)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->rebuild->run();
        $output->writeln(sprintf('Order pool: %d open, %d stale removed', $result['published'], $result['removed']));

        return Command::SUCCESS;
    }
}
