<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Lead\LeadEventInbox;
use App\Context\Postback\PostbackJobQueue;
use App\Context\Postback\PostbackRouter;
use App\Context\Postback\PostbackStage;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand('postback:dispatch', 'Turns lead events into postback jobs for the postbacks that listen')]
final class PostbackDispatchCommand extends Command
{
    public function __construct(
        private readonly LeadEventInbox $inbox,
        private readonly PostbackRouter $router,
        private readonly PostbackJobQueue $queue,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Dispatching postbacks');
        while (true) {
            try {
                $event = $this->inbox->pull();
            } catch (InvalidArgumentException $exception) {
                $output->writeln($exception->getMessage());
                continue;
            }
            if ($event === null) {
                usleep(200_000);
                continue;
            }

            try {
                $queued = 0;
                foreach ($this->router->route($event) as $job) {
                    $this->queue->publish(PostbackStage::First, $job);
                    ++$queued;
                }
            } catch (Throwable $exception) {
                $output->writeln('Postback dispatch failed: ' . $exception->getMessage());

                return Command::FAILURE;
            }

            $this->inbox->ack();
            if ($queued > 0) {
                $output->writeln(sprintf('%s %s -> %d', $event->name, $event->leadUuid ?? '-', $queued));
            }
        }
    }
}
