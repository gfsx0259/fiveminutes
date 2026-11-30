<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Postback\PostbackCourier;
use App\Context\Postback\PostbackJobInboxes;
use App\Context\Postback\PostbackStage;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use ValueError;

#[AsCommand('postback:deliver', 'Sends the postback jobs of one stage: the first try or a retry')]
final class PostbackDeliverCommand extends Command
{
    public function __construct(
        private readonly PostbackJobInboxes $inboxes,
        private readonly PostbackCourier $courier,
    ) {
        parent::__construct();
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
            $stage = PostbackStage::from((string) $input->getArgument('stage'));
        } catch (ValueError) {
            $output->writeln('Stage must be deliveries, retry.30s or retry.5m');

            return Command::INVALID;
        }
        $inbox = $this->inboxes->open($stage);
        $output->writeln('Delivering postbacks, stage ' . $stage->value);
        while (true) {
            try {
                $job = $inbox->pull();
            } catch (InvalidArgumentException $exception) {
                $output->writeln($exception->getMessage());
                continue;
            }
            if ($job === null) {
                usleep(200_000);
                continue;
            }

            // A retry topic holds one delay, so the oldest job is the first to fall due: waiting for it holds back nothing that is ready.
            $wait = $job->dueAt - microtime(true);
            if ($wait > 0) {
                usleep((int) ($wait * 1_000_000));
            }

            try {
                $delivery = $this->courier->deliver($job, $stage);
            } catch (Throwable $exception) {
                $output->writeln('Postback delivery failed: ' . $exception->getMessage());

                return Command::FAILURE;
            }

            $inbox->ack();
            $output->writeln(sprintf(
                '%s %s %s',
                $job->id,
                $delivery?->status ?? 'dropped',
                $delivery === null ? '' : ($delivery->responseCode ?? $delivery->error),
            ));
        }
    }
}
