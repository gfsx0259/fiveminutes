<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\LeadEvent;
use App\Context\Lead\LeadEventInbox;
use App\Context\Postback\PostbackJobQueue;
use App\Context\Postback\PostbackRouter;
use App\Context\Postback\PostbackStage;
use App\Context\Queue\FailedMessageDesk;
use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Outage;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @extends ConsumerCommand<LeadEvent>
 */
#[AsCommand('postback:dispatch', 'Turns lead events into postback jobs for the postbacks that listen')]
final class PostbackDispatchCommand extends ConsumerCommand
{
    public function __construct(
        private readonly LeadEventInbox $inbox,
        private readonly PostbackRouter $router,
        private readonly PostbackJobQueue $queue,
        EventDispatcherInterface $events,
        FailedMessageDesk $failed,
        Outage $outage,
    ) {
        parent::__construct($events, $failed, $outage);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Dispatching postbacks');

        return $this->consume($output);
    }

    protected function inbox(): Inbox
    {
        return $this->inbox;
    }

    protected function handle(object $message): ?string
    {
        $queued = 0;
        foreach ($this->router->route($message) as $job) {
            $this->queue->publish(PostbackStage::First, $job);
            ++$queued;
        }

        return $queued > 0 ? sprintf('%s %s -> %d', $message->name, $message->leadUuid ?? '-', $queued) : null;
    }
}
