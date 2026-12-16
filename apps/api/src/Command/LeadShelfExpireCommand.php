<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\LeadShelfExpiry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Soft-expires in-stock leads at or past each org's shelf horizon (status → expired)
 * and cancels their scheduled live inject. Idempotent — safe hourly via Ofelia.
 */
#[AsCommand(
    name: 'cron:leads:expire-stock',
    description: 'Expire in-stock leads past the shelf horizon',
)]
final class LeadShelfExpireCommand extends Command
{
    public function __construct(private readonly LeadShelfExpiry $expiry)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $result = $this->expiry->runAll();
        $io->success(sprintf(
            'Shelf expire done: organizations=%d expired=%d cancelledInject=%d',
            $result['organizations'],
            $result['expired'],
            $result['cancelledInject'],
        ));

        return Command::SUCCESS;
    }
}
