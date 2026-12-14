<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\Lead;
use App\Context\Lead\LeadInbox;
use App\Context\Lead\Sale;
use App\Context\Queue\FailedMessageDesk;
use App\Context\Tree\PoolRebuild;
use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Outage;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @extends ConsumerCommand<Lead>
 */
#[AsCommand('lead:match', 'Sells a mined lead or leaves it in stock')]
final class MatchLeadsCommand extends ConsumerCommand
{
    public function __construct(
        private readonly LeadInbox $inbox,
        private readonly Sale $sale,
        private readonly PoolRebuild $pool,
        EventDispatcherInterface $events,
        FailedMessageDesk $failed,
        Outage $outage,
    ) {
        parent::__construct($events, $failed, $outage);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pool = $this->pool->run();
        $output->writeln(sprintf('Matching leads, %d open order(s) in the pool', $pool['published']));

        return $this->consume($output);
    }

    protected function inbox(): Inbox
    {
        return $this->inbox;
    }

    protected function handle(object $message): ?string
    {
        $stored = $this->sale->place($message);

        return $stored->getUuid() . ' ' . $stored->getStatus()->value;
    }
}
