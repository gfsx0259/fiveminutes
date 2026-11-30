<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Context\Lead\LeadEvent;
use App\Context\User\UserRole;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * Picks the postbacks that listen to a lead event: the owner took part in the lead or is an admin of the organization,
 * the event is not a test one unless the postback asks for it, and the filters pass.
 */
final readonly class PostbackRouter
{
    public function __construct(
        private PostbackRegistry $registry,
        private PostbackFilters $filters,
        private UuidFactoryInterface $uuids,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return Collection<int, PostbackJob>
     */
    public function route(LeadEvent $event): Collection
    {
        $name = PostbackEvent::tryFrom($event->name);
        if ($name === null) {
            return new ArrayCollection();
        }
        $payload = new PostbackPayload($event->data);
        $jobs = [];
        foreach ($this->registry->active($event->organizationId, $name) as $postback) {
            $mine = in_array($postback->getAccountId(), $event->participants, true)
                || $postback->getOwnerRole() === UserRole::Admin->value;
            if (!$mine) {
                continue;
            }
            try {
                if (!$this->filters->pass($this->filters->parse($postback->getFilters()), $payload)) {
                    continue;
                }
            } catch (InvalidArgumentException $exception) {
                $this->logger->warning('Postback ' . $postback->getId() . ' has a broken filter: ' . $exception->getMessage());
                continue;
            }
            $jobs[] = new PostbackJob(
                $this->uuids->uuid4()->toString(),
                $postback->getId(),
                $name->value,
                $event->leadUuid,
                $event->isTest,
                $event->data,
                0.0,
            );
        }

        return new ArrayCollection($jobs);
    }
}
