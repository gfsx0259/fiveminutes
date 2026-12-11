<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Crm\CrmJobQueue;
use App\Context\Crm\CrmRouter;
use App\Context\Crm\CrmStage;
use App\Context\Lead\LeadEvent;
use App\Context\Lead\LeadEventInbox;
use App\Context\Lead\LeadEventInboxes;
use App\Context\Queue\FailedMessageDesk;
use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Outage;
use LogicException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @extends ConsumerCommand<LeadEvent>
 */
#[AsCommand('crm:dispatch', 'Turns sold leads into push jobs for the CRM of the seller')]
final class CrmDispatchCommand extends ConsumerCommand
{
    private ?LeadEventInbox $inbox = null;

    public function __construct(
        private readonly LeadEventInboxes $inboxes,
        private readonly CrmRouter $router,
        private readonly CrmJobQueue $queue,
        EventDispatcherInterface $events,
        FailedMessageDesk $failed,
        Outage $outage,
    ) {
        parent::__construct($events, $failed, $outage);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->inbox = $this->inboxes->open($_ENV['RIDER_KAFKA_CRM_DISPATCH_GROUP'] ?? 'rider-crm-dispatch');
        $output->writeln('Dispatching CRM pushes');

        return $this->consume($output);
    }

    protected function inbox(): Inbox
    {
        return $this->inbox ?? throw new LogicException('The queue is not open yet');
    }

    protected function handle(object $message): ?string
    {
        $job = $this->router->route($message);
        if ($job === null) {
            return null;
        }
        $this->queue->publish(CrmStage::First, $job);

        return sprintf('%s %s -> %s', $message->name, $message->leadUuid ?? '-', $job->connectionId);
    }
}
