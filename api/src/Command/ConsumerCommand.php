<?php

declare(strict_types=1);

namespace App\Command;

use App\Infrastructure\Kafka\AfterMessage;
use InvalidArgumentException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * A worker that takes messages from a queue one by one. The loop is the same everywhere: take a message, handle it,
 * report `AfterMessage` so listeners can clean up, and only then acknowledge it, so a crash leaves the message in the queue.
 * A message that fails stops the worker; the process manager starts it again and the message is taken once more.
 *
 * @template TMessage of object
 */
abstract class ConsumerCommand extends Command
{
    public function __construct(private readonly EventDispatcherInterface $events)
    {
        parent::__construct();
    }

    /**
     * The next message, or null when the queue is empty. A broken message is dropped by throwing InvalidArgumentException.
     *
     * @return TMessage|null
     */
    abstract protected function next(): ?object;

    /**
     * Does the work for a message. The returned line, if any, goes to the output.
     *
     * @param TMessage $message
     */
    abstract protected function handle(object $message): ?string;

    abstract protected function acknowledge(): void;

    /**
     * Runs before the message is handled, for a worker that has to wait for the message to fall due.
     *
     * @param TMessage $message
     */
    protected function beforeHandle(object $message): void {}

    protected function consume(OutputInterface $output): int
    {
        while (true) {
            try {
                $message = $this->next();
            } catch (InvalidArgumentException $exception) {
                $output->writeln($exception->getMessage());
                continue;
            }
            if ($message === null) {
                usleep(200_000);
                continue;
            }

            $this->beforeHandle($message);
            try {
                $line = $this->handle($message);
            } catch (Throwable $exception) {
                $output->writeln($this->getName() . ' failed: ' . $exception->getMessage());

                return Command::FAILURE;
            } finally {
                $this->events->dispatch(new AfterMessage());
            }

            $this->acknowledge();
            if ($line !== null && $line !== '') {
                $output->writeln($line);
            }
        }
    }
}
