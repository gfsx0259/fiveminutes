<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Queue\FailedMessage;
use App\Context\Queue\FailedMessageDesk;
use App\Context\Queue\FailedMessageRepository;
use DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('queue:failed', 'Lists the messages the workers set aside and sends them again')]
final class FailedMessagesCommand extends Command
{
    public function __construct(
        private readonly FailedMessageRepository $messages,
        private readonly FailedMessageDesk $desk,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('retry', null, InputOption::VALUE_REQUIRED, 'Id of the message to send again')
            ->addOption('retry-all', null, InputOption::VALUE_NONE, 'Send every waiting message again, the oldest first');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = (string) $input->getOption('retry');
        $waiting = array_reverse($this->messages->waiting()->toArray());
        $chosen = $id !== ''
            ? [$id]
            : ($input->getOption('retry-all') ? array_map(static fn (FailedMessage $message): string => $message->getId(), $waiting) : []);
        if ($chosen === []) {
            foreach ($waiting as $message) {
                $output->writeln(sprintf(
                    '%s  %s  %s  %s  %s',
                    $message->getId(),
                    $message->getCreatedAt()->format(DATE_ATOM),
                    $message->getWorker(),
                    $message->getLeadUuid() ?? '-',
                    $message->getError(),
                ));
            }
            $output->writeln(sprintf('%d message(s) waiting', count($waiting)));

            return Command::SUCCESS;
        }

        foreach ($chosen as $messageId) {
            try {
                $this->desk->resend($messageId);
            } catch (DomainException $exception) {
                $output->writeln($messageId . ': ' . $exception->getMessage());

                return Command::FAILURE;
            }
            $output->writeln('Sent again: ' . $messageId);
        }

        return Command::SUCCESS;
    }
}
