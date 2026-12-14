<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Lead\LeadRepository;
use App\Context\Postback\HostBreaker;
use App\Context\Postback\PostbackProbe;
use App\Context\Postback\PostbackRequest;
use App\Context\Postback\PostbackSender;
use InvalidArgumentException;

/**
 * Makes one try to push a lead: renders the request of the adapter from the lead and the connection as they are now,
 * sends it, reads the answer, writes the journal and, when the try failed in a way that may pass, queues the retry.
 */
final readonly class CrmCourier
{
    public function __construct(
        private CrmConnectionRepository $connections,
        private CrmAdapterRepository $adapters,
        private LeadRepository $leads,
        private CrmConnectionKit $kit,
        private CrmRequestBuilder $requests,
        private CrmAnswerReader $answers,
        private PostbackSender $sender,
        private HostBreaker $breaker,
        private CrmJournal $journal,
        private CrmJobQueue $queue,
        private CrmFailureWatch $watch,
        private Clock $clock,
    ) {}

    /**
     * Null means the connection or the lead is gone, or the connection was paused while the job waited, so nothing is sent.
     */
    public function deliver(CrmJob $job, CrmStage $stage): ?CrmDelivery
    {
        $connection = $this->connections->findById($job->connectionId);
        $adapter = $connection === null ? null : $this->adapters->findById($connection->getAdapterId());
        $lead = $this->leads->findByUuid($job->leadUuid);
        if ($connection === null || $adapter === null || $lead === null || !$connection->isActive() || $lead->getSellerId() !== $connection->getAccountId()) {
            return null;
        }
        $secrets = $this->kit->secrets($adapter, $connection);
        $schema = $adapter->getPushSchema();

        try {
            $request = $this->requests->build($schema, $this->kit->context($adapter, $connection, CrmLeadValues::of($lead)));
        } catch (InvalidArgumentException $exception) {
            return $this->journal->record(
                $job->id,
                $stage->attempt(),
                $connection,
                $job->leadUuid,
                CrmDelivery::PUSH,
                false,
                CrmDelivery::FAILED,
                new PostbackRequest('', '', [], ''),
                null,
                '',
                $exception->getMessage(),
                null,
                0,
                null,
                $secrets,
            );
        }

        if ($connection->isHeld()) {
            return $this->journal->record(
                $job->id,
                $stage->attempt(),
                $connection,
                $job->leadUuid,
                CrmDelivery::PUSH,
                false,
                CrmDelivery::HELD,
                $request,
                null,
                '',
                'The CRM is paused by the team, the lead waits for it to be resumed',
                null,
                0,
                null,
                $secrets,
            );
        }

        $probe = $this->probe($request);
        /** @var array<string, mixed> $response */
        $response = $schema['response'] ?? [];
        $answer = $probe->code === null ? null : $this->answers->read($response, $probe->code, $probe->body);

        $next = $stage->onFailure();
        $retryAt = null;
        if ($answer?->accepted === true) {
            $status = CrmDelivery::SENT;
            $error = '';
        } elseif ($probe->retryable && $next !== null) {
            $status = CrmDelivery::RETRY;
            $retryAt = $this->clock->now()->modify('+' . $next->delay() . ' seconds');
            $error = $this->failure($probe, $answer);
        } else {
            $status = CrmDelivery::FAILED;
            $error = $this->failure($probe, $answer);
        }
        $delivery = $this->journal->record(
            $job->id,
            $stage->attempt(),
            $connection,
            $job->leadUuid,
            CrmDelivery::PUSH,
            false,
            $status,
            $request,
            $probe->code,
            $probe->body,
            $error,
            $answer,
            $probe->durationMs,
            $retryAt,
            $secrets,
        );
        if ($status === CrmDelivery::SENT && !$lead->isDelivered()) {
            $this->leads->add($lead->withDelivered(true, false, $this->clock));
        } elseif ($status === CrmDelivery::FAILED && !$lead->isDelivered()) {
            $this->leads->add($lead->withDelivered(false, true, $this->clock));
        }
        if ($next !== null && $retryAt !== null) {
            $this->queue->publish($next, $job->due(microtime(true) + $next->delay()));
        }
        $this->watch->after($connection, $delivery);

        return $delivery;
    }

    private function failure(PostbackProbe $probe, ?CrmAnswer $answer): string
    {
        if ($probe->error !== '') {
            return $probe->error;
        }
        if ($answer !== null && $answer->error !== '') {
            return $answer->error;
        }

        return $probe->succeeded() ? 'The CRM did not confirm the lead' : 'HTTP ' . $probe->code;
    }

    private function probe(PostbackRequest $request): PostbackProbe
    {
        if (!$this->breaker->allows($request->url)) {
            return new PostbackProbe(null, '', 'The CRM keeps failing, skipped for now', 0, true);
        }
        $probe = $this->sender->probe($request);
        if ($probe->succeeded() || ($probe->code !== null && !$probe->retryable)) {
            $this->breaker->succeeded($request->url);
        } elseif ($probe->retryable) {
            $this->breaker->failed($request->url);
        }

        return $probe;
    }
}
