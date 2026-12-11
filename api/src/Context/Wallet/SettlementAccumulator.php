<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Context\Queue\FailedMessageDesk;
use App\Infrastructure\Outage;
use Psr\Log\LoggerInterface;
use Throwable;

final class SettlementAccumulator
{
    public const string WORKER = 'wallet:settle';

    private const int FLUSH_COUNT = 200;
    private const int FLUSH_INTERVAL_SECONDS = 30;
    private const array PAUSES_MS = [200, 1000];

    /** @var list<SettlementInboxItem> */
    private array $buffer = [];

    private ?int $bufferedSince = null;

    public function __construct(
        private readonly SettlementApply $apply,
        private readonly LoggerInterface $logger,
        private readonly FailedMessageDesk $failed,
        private readonly Outage $outage,
    ) {}

    public function add(SettlementInboxItem $item): void
    {
        $this->buffer[] = $item;
        $this->bufferedSince ??= time();
        if (count($this->buffer) >= self::FLUSH_COUNT) {
            $this->flush();
        }
    }

    public function onIdle(): void
    {
        if ($this->bufferedSince !== null && time() - $this->bufferedSince >= self::FLUSH_INTERVAL_SECONDS) {
            $this->flush();
        }
    }

    public function onShutdown(): void
    {
        $this->flush();
    }

    private function flush(): void
    {
        if ($this->buffer === []) {
            return;
        }

        $outageAt = null;
        foreach ($this->buffer as $index => $item) {
            if (!$this->settle($item)) {
                $outageAt = $index;
                break;
            }
        }

        $this->buffer = $outageAt === null
            ? []
            : array_values(array_slice($this->buffer, $outageAt));

        $this->bufferedSince = $this->buffer === [] ? null : time();
    }

    private function settle(SettlementInboxItem $item): bool
    {
        if ($item->payload instanceof Throwable) {
            return $this->setAside($item, $item->payload, 1);
        }

        for ($attempt = 1; ; ++$attempt) {
            try {
                $this->apply->apply($item->payload);
                $item->ack();

                return true;
            } catch (Throwable $exception) {
                $this->log($item, $exception);
                if ($this->outage->caused($exception)) {
                    return false;
                }
            }
            $pause = self::PAUSES_MS[$attempt - 1] ?? null;
            if ($pause === null) {
                return $this->setAside($item, $exception, $attempt);
            }
            usleep($pause * 1000);
        }
    }

    private function setAside(SettlementInboxItem $item, Throwable $error, int $attempts): bool
    {
        try {
            $this->failed->park(self::WORKER, $item->message, $error, $attempts);
            $item->ack();

            return true;
        } catch (Throwable $exception) {
            $this->log($item, $exception);

            return false;
        }
    }

    private function log(SettlementInboxItem $item, Throwable $exception): void
    {
        $this->logger->error('Settlement apply failed', [
            'leadUuid' => $item->payload instanceof SettlementPayload ? $item->payload->leadUuid : '',
            'error' => $exception->getMessage(),
        ]);
    }
}
