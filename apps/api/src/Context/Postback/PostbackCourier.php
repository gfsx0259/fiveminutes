<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Clock;

/**
 * Makes one try for a job: renders the request with the current postback, sends it, writes the journal
 * and, when the try failed in a way that may pass, puts the job in the next retry topic.
 */
final readonly class PostbackCourier
{
    public function __construct(
        private PostbackRegistry $registry,
        private PostbackRenderer $renderer,
        private PostbackSender $sender,
        private HostBreaker $breaker,
        private PostbackJournal $journal,
        private PostbackJobQueue $queue,
        private Clock $clock,
    ) {}

    /**
     * Null means the postback was deleted or switched off while the job waited, so nothing is sent.
     */
    public function deliver(PostbackJob $job, PostbackStage $stage): ?PostbackDelivery
    {
        $postback = $this->registry->find($job->postbackId);
        if ($postback === null || !$postback->isActive()) {
            return null;
        }
        $request = $this->renderer->render($postback, new PostbackPayload($job->values));
        $probe = $this->probe($request);

        $next = $stage->onFailure();
        $retryAt = null;
        if ($probe->succeeded()) {
            $status = PostbackDelivery::SENT;
        } elseif ($probe->retryable && $next !== null) {
            $status = PostbackDelivery::RETRY;
            $retryAt = $this->clock->now()->modify('+' . $next->delay() . ' seconds');
        } else {
            $status = PostbackDelivery::FAILED;
        }
        $delivery = $this->journal->record($job->id, $stage->attempt(), $postback, $job->leadUuid, $job->isTest, $request, $probe, $status, $retryAt);
        if ($next !== null && $retryAt !== null) {
            $this->queue->publish($next, $job->due(microtime(true) + $next->delay()));
        }

        return $delivery;
    }

    private function probe(PostbackRequest $request): PostbackProbe
    {
        if (!$this->breaker->allows($request->url)) {
            return new PostbackProbe(null, '', 'The endpoint keeps failing, skipped for now', 0, true);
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
