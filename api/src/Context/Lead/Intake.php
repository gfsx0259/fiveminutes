<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Postback\PostbackDispatcher;
use App\Context\Postback\PostbackEvent;
use App\Context\Team\TeamUnitRepository;
use App\Context\User\AccountStanding;
use App\Context\User\NotBuyerException;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use Yiisoft\Validator\ValidatorInterface;

final readonly class Intake
{
    public function __construct(
        private UserRepository $users,
        private LeadFactory $leads,
        private LeadQueue $queue,
        private PostbackDispatcher $postbacks,
        private ValidatorInterface $validator,
        private TeamUnitRepository $units,
        private AccountStanding $standing,
        private LeadFingerprints $fingerprints,
    ) {}

    /**
     * @param array<mixed, mixed> $body
     */
    public function accept(string $apiKey, array $body): Lead
    {
        return $this->receive($this->buyer($apiKey), $body);
    }

    /**
     * One buyer check for the whole batch; a bad row does not stop the others.
     *
     * @param list<array<mixed, mixed>> $rows
     * @return array{accepted: int, rejected: list<array{line: int, errors: array<string, string>}>}
     */
    public function acceptMany(string $apiKey, array $rows): array
    {
        $buyer = $this->buyer($apiKey);
        $accepted = 0;
        $rejected = [];
        foreach ($rows as $index => $row) {
            try {
                $this->receive($buyer, $row);
                ++$accepted;
            } catch (LeadRejectedException $exception) {
                // Line 1 is the CSV header, so the first lead sits on line 2.
                $rejected[] = ['line' => $index + 2, 'errors' => $exception->errors()];
            }
        }

        return ['accepted' => $accepted, 'rejected' => $rejected];
    }

    private function buyer(string $apiKey): User
    {
        $buyer = $this->users->findByApiKey($apiKey);
        if ($buyer === null) {
            throw new UnknownApiKeyException();
        }
        if ($buyer->getRole() !== UserRole::Buyer) {
            throw new NotBuyerException();
        }
        $this->standing->requireActive($buyer);

        return $buyer;
    }

    /**
     * @param array<mixed, mixed> $body
     */
    private function receive(User $buyer, array $body): Lead
    {
        $form = LeadForm::from($body);
        /** @var array<string, string> $errors */
        $errors = $this->validator->validate($form)->getFirstErrorMessagesIndexedByPath();
        $teamId = $form->teamId();
        if ($errors === [] && $teamId !== null && $this->units->treeOf($buyer->getId())->find($teamId) === null) {
            $errors = ['team_id' => 'No team with this id in your account'];
        }
        if ($errors !== []) {
            $this->postbacks->rejected($buyer, $body, $errors);

            throw new LeadRejectedException($errors);
        }
        $lead = $this->leads->receive($buyer, $form);
        try {
            $this->admit($lead);
        } catch (LeadRejectedException $exception) {
            $this->postbacks->rejected($buyer, $body, $exception->errors());

            throw $exception;
        }
        $this->postbacks->lead(PostbackEvent::Accepted, $lead);

        return $lead;
    }

    private function admit(Lead $lead): void
    {
        if ($lead->isTest()) {
            $this->queue->publish($lead);

            return;
        }
        $this->fingerprints->admit($lead, fn () => $this->queue->publish($lead));
    }
}
