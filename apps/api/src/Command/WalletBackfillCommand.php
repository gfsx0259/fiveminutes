<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Wallet\PayoutWalletBackfill;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('wallet:backfill', 'Links funds requests to payout wallets and verifies the wallets of paid withdrawals')]
final class WalletBackfillCommand extends Command
{
    public function __construct(private readonly PayoutWalletBackfill $backfill)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->backfill->run();
        $output->writeln(sprintf('Requests linked: %d, wallets verified: %d', $result['linked'], $result['verified']));

        return Command::SUCCESS;
    }
}
