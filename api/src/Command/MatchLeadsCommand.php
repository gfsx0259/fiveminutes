<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\Lead;
use App\Context\Lead\LeadInbox;
use App\Context\Lead\Sale;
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
        EventDispatcherInterface $events,
    ) {
        parent::__construct($events);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Matching leads');

        return $this->consume($output);
    }

    protected function next(): ?object
    {
        return $this->inbox->pull();
    }

    protected function handle(object $message): ?string
    {
        $stored = $this->sale->place($message);

        return $stored->getUuid() . ' ' . $stored->getStatus()->value;
    }

    protected function acknowledge(): void
    {
        $this->inbox->ack();
    }
}
