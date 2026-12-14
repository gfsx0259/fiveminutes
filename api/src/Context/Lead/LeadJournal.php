<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Market\Markup;
use App\Context\Market\OrganizationMarkup;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Team\TeamAssets;
use App\Context\Team\TeamOrders;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use App\Context\Wallet\LeadPayouts;
use App\Value\MetaMap;

final readonly class LeadJournal
{
    public function __construct(
        private LeadRepository $leads,
        private UserRepository $users,
        private OrganizationMarkup $markup,
        private LiveDayInjectStore $liveInject,
        private TeamOrders $teamOrders,
        private TeamAssets $teamAssets,
        private LeadConversionNoteRepository $notes,
        private LeadPayouts $payouts,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function forSeat(Seat $seat): array
    {
        $user = $seat->getAccount();
        $organizationId = $user->getOrganizationId();
        $leads = match ($user->getRole()) {
            UserRole::Buyer => $seat->unitId() === null
                ? $this->leads->findMined($organizationId, $user->getId())
                : $this->leads->findMinedInTeams($organizationId, $user->getId(), $this->teamAssets->reachable($seat)),
            UserRole::Partner => ($visible = $this->teamOrders->visibleOrderIds($seat)) === null
                ? $this->leads->findPurchased($organizationId, $user->getId())
                : $this->leads->findPurchasedInOrders($organizationId, $user->getId(), array_keys($visible)),
            UserRole::Admin => $this->leads->findByOrganization($organizationId),
        };

        $emails = $this->emails($organizationId);
        $leadList = [];
        foreach ($leads as $lead) {
            $leadList[] = $lead;
        }
        $overlay = $user->getRole() === UserRole::Admin
            ? $this->liveInject->overlayByLeadUuids(array_map(static fn (Lead $lead): string => $lead->getUuid(), $leadList))
            : [];
        $reasons = $this->reasons($leadList);
        $paid = match ($user->getRole()) {
            UserRole::Admin => $this->payouts->ofOrganization($organizationId),
            UserRole::Buyer => $this->payouts->ofOrganization($organizationId, $user->getId()),
            UserRole::Partner => [],
        };
        $pricing = [];
        $rows = [];
        foreach ($leadList as $lead) {
            $sellerId = $lead->getSellerId();
            $markup = $pricing[$sellerId ?? ''] ??= $this->markup->forSale($organizationId, $sellerId);
            $rows[] = $this->row(
                $lead,
                $emails,
                $seat,
                $markup,
                $paid[$lead->getUuid()] ?? null,
                $overlay[$lead->getUuid()] ?? null,
                $reasons[$lead->getUuid()] ?? '',
            );
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function oneForSeat(Seat $seat, string $uuid): ?array
    {
        $user = $seat->getAccount();
        $lead = $this->leads->findByUuid($uuid);
        if ($lead === null || !$this->allows($user, $lead) || !$this->seesTeam($seat, $lead)) {
            return null;
        }

        $overlay = $user->getRole() === UserRole::Admin
            ? $this->liveInject->overlayByLeadUuids([$uuid])[$uuid] ?? null
            : null;

        return $this->row(
            $lead,
            $this->emails($user->getOrganizationId()),
            $seat,
            $this->markup->forSale($user->getOrganizationId(), $lead->getSellerId()),
            $this->payouts->ofLead($uuid),
            $overlay,
            $this->reasons([$lead])[$uuid] ?? '',
        );
    }

    private function seesTeam(Seat $seat, Lead $lead): bool
    {
        if ($seat->getAccount()->getRole() === UserRole::Buyer) {
            return $seat->unitId() === null || in_array($lead->getTeamId(), $this->teamAssets->reachable($seat), true);
        }

        return $this->teamOrders->sees($seat, $lead->getOrderId());
    }

    /**
     * @return array<string, string>
     */
    private function emails(string $organizationId): array
    {
        $emails = [];
        foreach ($this->users->findByOrganization($organizationId) as $member) {
            $emails[$member->getId()] = $member->getEmail();
        }

        return $emails;
    }

    /**
     * @param list<Lead> $leads
     * @return array<string, string>
     */
    private function reasons(array $leads): array
    {
        $rejected = [];
        foreach ($leads as $lead) {
            if ($lead->isClientRejected()) {
                $rejected[] = $lead->getUuid();
            }
        }
        $reasons = [];
        foreach ($this->notes->rejectionsOf($rejected) as $note) {
            $reasons[$note->getLeadUuid()] = $note->getReason();
        }

        return $reasons;
    }

    /**
     * @param array<string, string> $emails
     * @param ?array{status: string, due_at: string, order_id: string} $inject
     * @return array<string, mixed>
     */
    private function row(
        Lead $lead,
        array $emails,
        Seat $seat,
        Markup $pricing,
        ?int $paidCents,
        ?array $inject = null,
        string $rejectReason = '',
    ): array {
        $viewer = $seat->getAccount();
        $sellerId = $lead->getSellerId();

        $row = [
            'uuid' => $lead->getUuid(),
            'buyerId' => $lead->getBuyerId(),
            'buyerEmail' => $emails[$lead->getBuyerId()] ?? '',
            'sellerId' => $sellerId,
            'sellerEmail' => $sellerId === null ? '' : ($emails[$sellerId] ?? ''),
            'orderId' => $lead->getOrderId(),
            'status' => $lead->getStatus()->value,
            'phone' => $lead->getPhone(),
            'email' => $lead->getEmail(),
            'firstName' => $lead->getFirstName(),
            'lastName' => $lead->getLastName(),
            'country' => $lead->getCountry(),
            'trafficSource' => $lead->getTrafficSource(),
            'age' => $lead->getAge(),
            'gender' => $lead->getGender(),
            'ip' => $lead->getIp(),
            'vertical' => $lead->getVertical(),
            'meta' => MetaMap::from($lead->getMeta())->forJson(),
            'presetId' => $lead->getPresetId(),
            'isTest' => $lead->isTest(),
            'teamId' => $lead->getTeamId(),
            'uniqId' => $lead->getUniqId(),
            'priceCents' => $lead->getPriceCents(),
            'createdAt' => $lead->getCreatedAt()->format(DATE_ATOM),
            'updatedAt' => $lead->getUpdatedAt()->format(DATE_ATOM),
            'soldAt' => $lead->getSoldAt()?->format(DATE_ATOM),
            'isDelivered' => $lead->isDelivered(),
            'deliveryError' => $lead->hasDeliveryError(),
            'clientStatus' => $lead->getClientStatus(),
            'clientDeposit' => $lead->hasClientDeposit(),
            'clientRejected' => $lead->isClientRejected(),
            'rejectReason' => $rejectReason,
        ];

        $catalogCents = $lead->getPriceCents();
        $row['buyerNetCents'] = $paidCents ?? $pricing->buyerNetCents($catalogCents);
        $row['paid'] = $paidCents !== null;

        if ($viewer->getRole() === UserRole::Partner) {
            $row['partnerPriceCents'] = $pricing->partnerPriceCents($catalogCents);
        }
        if ($viewer->getRole() === UserRole::Admin) {
            $row['platformFeeCents'] = $paidCents === null ? $pricing->platformFeeCents($catalogCents) : $catalogCents - $paidCents;
            if ($inject !== null) {
                $row['liveInjectStatus'] = $inject['status'];
                $row['liveInjectDueAt'] = (new \DateTimeImmutable($inject['due_at']))->format(DATE_ATOM);
                $row['liveInjectOrderId'] = $inject['order_id'];
            }
        }

        return $this->redact($row, $seat);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function redact(array $row, Seat $seat): array
    {
        $viewer = $seat->getAccount();
        $row['contactsHidden'] = !$seat->can(Permission::LeadsView);
        if ($row['contactsHidden']) {
            $row['phone'] = null;
            $row['email'] = null;
        }
        if ($viewer->getRole() === UserRole::Buyer) {
            unset($row['sellerId'], $row['sellerEmail'], $row['orderId']);
        } elseif ($viewer->getRole() === UserRole::Partner) {
            unset($row['buyerId'], $row['buyerEmail'], $row['buyerNetCents']);
        }

        return $row;
    }

    private function allows(User $user, Lead $lead): bool
    {
        if ($lead->getOrganizationId() !== $user->getOrganizationId()) {
            return false;
        }

        return match ($user->getRole()) {
            UserRole::Admin => true,
            UserRole::Buyer => $lead->getBuyerId() === $user->getId(),
            UserRole::Partner => $lead->getSellerId() === $user->getId(),
        };
    }
}