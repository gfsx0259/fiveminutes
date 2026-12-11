<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Postback\PostbackCourier;
use App\Context\Postback\PostbackJob;
use App\Context\Postback\PostbackJobInbox;
use App\Context\Postback\PostbackJobInboxes;
use App\Context\Postback\PostbackStage;
use App\Context\Queue\FailedMessageDesk;
use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Outage;
use LogicException;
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
#[AsCommand('postback:deliver', 'Sends the postback jobs of one stage: the first try or the retry')]
final class PostbackDeliverCommand extends ConsumerCommand
{
    private PostbackStage $stage = PostbackStage::First;
    private ?PostbackJobInbox $inbox = null;

    public function __construct(
        private readonly PostbackJobInboxes $inboxes,
        private readonly PostbackCourier $courier,
        EventDispatcherInterface $events,
        FailedMessageDesk $failed,
        Outage $outage,
    ) {
        parent::__construct($events, $failed, $outage);
    }

    protected function configure(): void
    {
        $this->addArgument(
            'stage',
            InputArgument::OPTIONAL,
            'deliveries or retry.1m',
            PostbackStage::First->value,
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->stage = PostbackStage::from((string) $input->getArgument('stage'));
        } catch (ValueError) {
            $output->writeln('Stage must be deliveries or retry.1m');

            return Command::INVALID;
        }
        $this->inbox = $this->inboxes->open($this->stage);
        $output->writeln('Delivering postbacks, stage ' . $this->stage->value);

        return $this->consume($output);
    }

    protected function inbox(): Inbox
    {
        return $this->inbox ?? throw new LogicException('The queue is not open yet');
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
}
