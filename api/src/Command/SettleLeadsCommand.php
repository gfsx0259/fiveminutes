<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Wallet\SettlementAccumulator;
use App\Context\Wallet\SettlementInbox;
use App\Context\Wallet\SettlementPayload;
use App\Infrastructure\Heartbeat;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand(SettlementAccumulator::WORKER, 'Apply partner, buyer and org balances from settlement queue')]
final class SettleLeadsCommand extends Command
{
    use Heartbeat;

    private bool $stopping = false;

    public function __construct(
        private readonly SettlementInbox $inbox,
        private readonly SettlementAccumulator $accumulator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Consuming lead settlements');
        pcntl_async_signals(true);
        foreach ([SIGTERM, SIGINT] as $signal) {
            pcntl_signal($signal, function (): void {
                $this->stopping = true;
            });
        }

        while (!$this->stopping) {
            $this->beat();
            $item = $this->inbox->pull();
            if ($item === null) {
                $this->accumulator->onIdle();
                usleep(200_000);
                continue;
            }

            try {
                $this->accumulator->add($item);
            } catch (Throwable $exception) {
                $output->writeln($exception->getMessage());

                return Command::FAILURE;
            }

            $output->writeln($item->payload instanceof SettlementPayload
                ? $item->payload->leadUuid . ' ' . $item->payload->kind->value
                : 'Broken settlement message: ' . $item->payload->getMessage());
        }
        $this->accumulator->onShutdown();

        return Command::SUCCESS;
    }
}
