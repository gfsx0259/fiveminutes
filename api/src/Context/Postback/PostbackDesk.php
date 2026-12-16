<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Clock;
use App\Context\Lead\Lead;
use App\Context\Lead\LeadRepository;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use Doctrine\Common\Collections\Collection;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class PostbackDesk
{
    public function __construct(
        private PostbackRepository $postbacks,
        private PostbackDeliveryRepository $deliveries,
        private PostbackFilters $filters,
        private PostbackPayloads $payloads,
        private PostbackRenderer $renderer,
        private PostbackSender $sender,
        private PostbackJournal $journal,
        private LeadRepository $leads,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    /**
     * @return Collection<int, Postback>
     */
    public function list(User $account): Collection
    {
        return $this->postbacks->findForAccount($account->getId());
    }

    /**
     * @param array<string, string> $headers
     * @param array<mixed, mixed> $filters
     */
    public function create(
        User $account,
        string $name,
        string $event,
        string $method,
        string $url,
        array $headers,
        string $body,
        array $filters,
        bool $active,
    ): Postback {
        $now = $this->clock->now();
        $postback = new Postback(
            $this->uuids->uuid4()->toString(),
            $account->getOrganizationId(),
            $account->getId(),
            $account->getRole()->value,
            $name,
            $event,
            $method,
            $url,
            $headers,
            $body,
            $this->filterRows($filters),
            $active,
            $now,
            $now,
        );
        $this->requireKnownMacros($postback);
        $this->requireEventFor($account, $postback);
        $this->entityManager->persist($postback);
        $this->entityManager->run();

        return $postback;
    }

    /**
     * @param array<string, string> $headers
     * @param array<mixed, mixed> $filters
     */
    public function update(
        User $account,
        string $id,
        string $name,
        string $event,
        string $method,
        string $url,
        array $headers,
        string $body,
        array $filters,
        bool $active,
    ): Postback {
        $postback = $this->owned($account, $id);
        $postback->revise(
            $name,
            $event,
            $method,
            $url,
            $headers,
            $body,
            $this->filterRows($filters),
            $active,
            $this->clock->now(),
        );
        $this->requireKnownMacros($postback);
        $this->requireEventFor($account, $postback);
        $this->entityManager->persist($postback);
        $this->entityManager->run();

        return $postback;
    }

    public function switch(User $account, string $id, bool $active): Postback
    {
        $postback = $this->owned($account, $id);
        $postback->switch($active, $this->clock->now());
        $this->entityManager->persist($postback);
        $this->entityManager->run();

        return $postback;
    }

    public function delete(User $account, string $id): void
    {
        $postback = $this->owned($account, $id);
        $this->entityManager->delete($postback);
        $this->entityManager->run();
    }

    /**
     * Sends the postback right now, with the lead the user picked or with a sample one.
     */
    public function test(User $account, string $id, ?string $leadUuid, bool $contacts): PostbackDelivery
    {
        $postback = $this->owned($account, $id);
        $event = $postback->getEvent();
        $at = $this->clock->now();
        if ($leadUuid === null || $leadUuid === '') {
            $payload = $this->payloads->sample($event, $at);
            $leadUuid = null;
        } else {
            $payload = $this->payloads->forLead($event, $this->visibleLead($account, $leadUuid, $contacts), $at);
        }
        $request = $this->renderer->render($postback, $payload);

        return $this->send($postback, $leadUuid, true, $request);
    }

    /**
     * Shows what the postback would send, without sending.
     */
    public function preview(User $account, string $id, ?string $leadUuid, bool $contacts): PostbackRequest
    {
        $postback = $this->owned($account, $id);
        $at = $this->clock->now();
        $payload = $leadUuid === null || $leadUuid === ''
            ? $this->payloads->sample($postback->getEvent(), $at)
            : $this->payloads->forLead($postback->getEvent(), $this->visibleLead($account, $leadUuid, $contacts), $at);

        return $this->renderer->render($postback, $payload);
    }

    /**
     * Sends a delivery again with the request it had, right now and without retries.
     */
    public function resend(User $account, string $deliveryId): PostbackDelivery
    {
        $old = $this->deliveries->findById($deliveryId);
        if ($old === null) {
            throw new PostbackMissingException('Delivery was not found');
        }
        $postback = $this->owned($account, $old->postbackId);

        return $this->send($postback, $old->leadUuid, $old->isTest, new PostbackRequest($old->method, $old->url, $old->headers, $old->body));
    }

    /**
     * What the dashboard shows: the newest deliveries of each postback and how the last day went.
     *
     * @param Collection<int, Postback> $postbacks
     * @return Collection<int, PostbackDelivery>
     */
    public function recent(Collection $postbacks, int $perPostback): Collection
    {
        return $this->deliveries->latest($this->ids($postbacks), $perPostback);
    }

    /**
     * @param Collection<int, Postback> $postbacks
     * @return Collection<int, PostbackTally>
     */
    public function tally(Collection $postbacks): Collection
    {
        return $this->deliveries->tally($this->ids($postbacks));
    }

    private function send(Postback $postback, ?string $leadUuid, bool $isTest, PostbackRequest $request): PostbackDelivery
    {
        $probe = $this->sender->probe($request);

        return $this->journal->record(
            $this->uuids->uuid4()->toString(),
            1,
            $postback,
            $leadUuid,
            $isTest,
            $request,
            $probe,
            $probe->succeeded() ? PostbackDelivery::SENT : PostbackDelivery::FAILED,
            null,
        );
    }

    /**
     * @param Collection<int, Postback> $postbacks
     * @return list<string>
     */
    private function ids(Collection $postbacks): array
    {
        return array_values($postbacks->map(static fn (Postback $postback): string => $postback->getId())->toArray());
    }

    private function owned(User $account, string $id): Postback
    {
        $postback = $this->postbacks->findById($id);
        if ($postback === null || $postback->getAccountId() !== $account->getId()) {
            throw new PostbackMissingException('Postback was not found');
        }

        return $postback;
    }

    private function visibleLead(User $account, string $uuid, bool $contacts): Lead
    {
        if (!$contacts) {
            throw new PostbackContactsForbiddenException();
        }
        $lead = $this->leads->findByUuid($uuid);
        if ($lead === null || $lead->getOrganizationId() !== $account->getOrganizationId()) {
            throw new PostbackMissingException('Lead was not found');
        }
        $own = $lead->getBuyerId() === $account->getId() || $lead->getSellerId() === $account->getId();
        if (!$own && $account->getRole() !== UserRole::Admin) {
            throw new PostbackMissingException('Lead was not found');
        }

        return $lead;
    }

    /**
     * @param array<mixed, mixed> $rows
     * @return list<array{field: string, operator: string, value: string}>
     */
    private function filterRows(array $rows): array
    {
        return array_map(static fn (PostbackFilter $filter): array => $filter->toArray(), $this->filters->parse($rows));
    }

    private function requireEventFor(User $account, Postback $postback): void
    {
        if (!$postback->getEvent()->isFor($account->getRole())) {
            throw new InvalidArgumentException(sprintf('The event "%s" is not available for your role', $postback->getEvent()->label()));
        }
    }

    private function requireKnownMacros(Postback $postback): void
    {
        $unknown = $this->renderer->unknownMacros($postback);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf(
                'Macro %s is not available for the event "%s"',
                '{{' . implode('}}, {{', $unknown) . '}}',
                $postback->getEvent()->label(),
            ));
        }
    }
}
