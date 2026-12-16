<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Queue\FailedMessageDesk;
use App\Infrastructure\Heartbeat;
use App\Infrastructure\Kafka\AfterMessage;
use App\Infrastructure\Kafka\BrokenMessageException;
use App\Infrastructure\Kafka\Inbox;
use App\Infrastructure\Outage;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * A worker that takes messages from a queue one by one. The loop is the same everywhere: take a message, handle it,
 * report `AfterMessage` so listeners can clean up, and only then acknowledge it, so a crash leaves the message in the queue.
 * A message that keeps failing is stored in `failed_messages` after a few tries and the worker goes on. When the cause is
 * the infrastructure, the worker stops instead: the process manager starts it again and the message is taken once more.
 *
 * @template TMessage of object
 */
abstract class ConsumerCommand extends Command
{
    use Heartbeat;

    private const array PAUSES_SECONDS = [1, 3];

    public function __construct(
        private readonly EventDispatcherInterface $events,
        private readonly FailedMessageDesk $failed,
        private readonly Outage $outage,
    ) {
        parent::__construct();
    }

    /**
     * @return Inbox<TMessage>
     */
    abstract protected function inbox(): Inbox;

    /**
     * Does the work for a message. The returned line, if any, goes to the output.
     *
     * @param TMessage $message
     */
    abstract protected function handle(object $message): ?string;

    /**
     * Runs before the message is handled, for a worker that has to wait for the message to fall due.
     *
     * @param TMessage $message
     */
    protected function beforeHandle(object $message): void {}

    protected function consume(OutputInterface $output): int
    {
        while (true) {
            $this->beat();
            try {
                $message = $this->inbox()->pull();
            } catch (BrokenMessageException $exception) {
                $output->writeln($exception->getMessage());
                $this->failed->park((string) $this->getName(), $exception->source, $exception, 1);
                $this->inbox()->ack();
                continue;
            }
            if ($message === null) {
                usleep(200_000);
                continue;
            }

            $this->beforeHandle($message);
            try {
                $line = $this->work($message, $output);
            } catch (Throwable $exception) {
                $output->writeln($this->getName() . ' stopped: ' . $exception->getMessage());

                return Command::FAILURE;
            }

            $this->inbox()->ack();
            if ($line !== null && $line !== '') {
                $output->writeln($line);
            }
        }
    }

    /**
     * @param TMessage $message
     */
    private function work(object $message, OutputInterface $output): ?string
    {
        for ($attempt = 1; ; ++$attempt) {
            try {
                return $this->handle($message);
            } catch (Throwable $exception) {
                $output->writeln($this->getName() . ' failed: ' . $exception->getMessage());
                if ($this->outage->caused($exception)) {
                    throw $exception;
                }
            } finally {
                $this->events->dispatch(new AfterMessage());
            }
            $pause = self::PAUSES_SECONDS[$attempt - 1] ?? null;
            if ($pause === null) {
                break;
            }
            sleep($pause);
        }

        $source = $this->inbox()->pending() ?? throw $exception;
        $stored = $this->failed->park((string) $this->getName(), $source, $exception, $attempt);

        return 'Set aside as failed message ' . $stored->getId();
    }
}
