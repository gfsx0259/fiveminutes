<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Postback\PostbackCourier;
use App\Context\Postback\PostbackJob;
use App\Context\Postback\PostbackJobInbox;
use App\Context\Postback\PostbackJobInboxes;
use App\Context\Postback\PostbackStage;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use ValueError;

/**
 * @extends ConsumerCommand<PostbackJob>
 */
#[AsCommand('postback:deliver', 'Sends the postback jobs of one stage: the first try or a retry')]
final class PostbackDeliverCommand extends ConsumerCommand
{
    private PostbackStage $stage = PostbackStage::First;
    private ?PostbackJobInbox $inbox = null;

    public function __construct(
        private readonly PostbackJobInboxes $inboxes,
        private readonly PostbackCourier $courier,
        EventDispatcherInterface $events,
    ) {
        parent::__construct($events);
    }

    protected function configure(): void
    {
        $this->addArgument(
            'stage',
            InputArgument::OPTIONAL,
            'deliveries, retry.30s or retry.5m',
            PostbackStage::First->value,
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->stage = PostbackStage::from((string) $input->getArgument('stage'));
        } catch (ValueError) {
            $output->writeln('Stage must be deliveries, retry.30s or retry.5m');

            return Command::INVALID;
        }
        $this->inbox = $this->inboxes->open($this->stage);
        $output->writeln('Delivering postbacks, stage ' . $this->stage->value);

        return $this->consume($output);
    }

    protected function next(): ?object
    {
        return $this->inbox?->pull();
    }

    protected function beforeHandle(object $message): void
    {
        // A retry topic holds one delay, so the oldest job is the first to fall due: waiting for it holds back nothing that is ready.
        $wait = $message->dueAt - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
    }

    protected function handle(object $message): ?string
    {
        $delivery = $this->courier->deliver($message, $this->stage);

        return sprintf(
            '%s %s %s',
            $message->id,
            $delivery?->status ?? 'dropped',
            $delivery === null ? '' : ($delivery->responseCode ?? $delivery->error),
        );
    }

    protected function acknowledge(): void
    {
        $this->inbox?->ack();
    }
}
