<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Market\OrderRepository;
use App\Context\Market\OrganizationMarkup;
use App\Context\Market\PresetRepository;
use App\Context\Market\SaleSplit;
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
        private PlacementRepository $placements,
        private OrderRepository $orders,
        private PresetRepository $presets,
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

        $leadList = [];
        foreach ($leads as $lead) {
            $leadList[] = $lead;
        }
        $paid = match ($user->getRole()) {
            UserRole::Admin => $this->payouts->ofOrganization($organizationId),
            UserRole::Buyer => $this->payouts->ofOrganization($organizationId, $user->getId()),
            UserRole::Partner => [],
        };

        return $this->rows($seat, $leadList, $this->emails($organizationId), $paid);
    }

    /**
     * @return array{leads: list<array<string, mixed>>, total: int, reviewCount?: int, partners?: list<string>, affiliates?: list<string>}
     */
    public function pageForSeat(Seat $seat, LeadListQuery $query, string $partnerEmail, string $affiliateEmail): array
    {
        $user = $seat->getAccount();
        $organizationId = $user->getOrganizationId();
        $emails = $this->emails($organizationId);
        $scope = $this->scopeWithSearch($seat, $emails, $partnerEmail, $affiliateEmail, $query->search);
        $leadList = [];
        $total = 0;
        if ($scope !== null && ($seat->can(Permission::LeadsView) || !$query->searchesContacts())) {
            foreach ($this->leads->listPage($scope, $query) as $lead) {
                $leadList[] = $lead;
            }
            $total = $this->leads->listTotal($scope, $query);
        }
        $paid = $user->getRole() === UserRole::Partner
            ? []
            : $this->payouts->ofLeads(array_map(static fn (Lead $lead): string => $lead->getUuid(), $leadList));

        $page = ['leads' => $this->rows($seat, $leadList, $emails, $paid, $this->grains($organizationId, $leadList)), 'total' => $total];
        if ($user->getRole() === UserRole::Admin) {
            $page['reviewCount'] = $this->leads->listTotal(new LeadScope($organizationId), new LeadListQuery(review: true));
            $page['partners'] = $this->emailsOf($organizationId, UserRole::Partner);
            $page['affiliates'] = $this->emailsOf($organizationId, UserRole::Buyer);
        }

        return $page;
    }

    /**
     * @param array<string, string> $emails
     */
    private function scopeOf(Seat $seat, array $emails, string $partnerEmail, string $affiliateEmail): ?LeadScope
    {
        $user = $seat->getAccount();
        $organizationId = $user->getOrganizationId();
        if ($user->getRole() === UserRole::Buyer) {
            return new LeadScope($organizationId, buyerId: $user->getId(), teamIds: $seat->unitId() === null ? null : $this->teamAssets->reachable($seat));
        }
        if ($user->getRole() === UserRole::Partner) {
            $visible = $this->teamOrders->visibleOrderIds($seat);

            return new LeadScope($organizationId, sellerId: $user->getId(), orderIds: $visible === null ? null : array_map('strval', array_keys($visible)));
        }
        $ids = array_flip($emails);
        $sellerId = $partnerEmail === '' ? null : ($ids[$partnerEmail] ?? '');
        $buyerId = $affiliateEmail === '' ? null : ($ids[$affiliateEmail] ?? '');
        if ($sellerId === '' || $buyerId === '') {
            return null;
        }

        return new LeadScope($organizationId, buyerId: $buyerId, sellerId: $sellerId);
    }

    /**
     * Same scope as the journal list page (partner/affiliate filters + universal search).
     */
    public function scopeForFilters(Seat $seat, LeadListQuery $query, string $partnerEmail, string $affiliateEmail): ?LeadScope
    {
        $organizationId = $seat->getAccount()->getOrganizationId();

        return $this->scopeWithSearch($seat, $this->emails($organizationId), $partnerEmail, $affiliateEmail, $query->search);
    }

    /**
     * Resolve partner/affiliate emails from universal search into scope id lists.
     *
     * @param array<string, string> $emails
     * @param list<LeadSearchClause> $search
     */
    public function scopeWithSearch(Seat $seat, array $emails, string $partnerEmail, string $affiliateEmail, array $search): ?LeadScope
    {
        $base = $this->scopeOf($seat, $emails, $partnerEmail, $affiliateEmail);
        if ($base === null || $seat->getAccount()->getRole() !== UserRole::Admin) {
            return $base;
        }
        $ids = array_flip($emails);
        $sellerIds = null;
        $buyerIds = null;
        $excludeSellerIds = null;
        $excludeBuyerIds = null;
        foreach ($search as $clause) {
            if ($clause->field !== 'partner' && $clause->field !== 'affiliate') {
                continue;
            }
            $resolved = [];
            foreach ($clause->values() as $email) {
                $id = $ids[$email] ?? null;
                if (is_string($id) && $id !== '') {
                    $resolved[] = $id;
                }
            }
            if ($resolved === [] && in_array($clause->operator, ['in', 'not_in'], true)) {
                return new LeadScope($base->organizationId, buyerIds: [], sellerIds: []);
            }
            if ($clause->field === 'partner') {
                if ($clause->operator === 'not_in') {
                    $excludeSellerIds = array_values(array_unique([...($excludeSellerIds ?? []), ...$resolved]));
                } else {
                    $sellerIds = array_values(array_unique([...($sellerIds ?? []), ...$resolved]));
                }
            } else {
                if ($clause->operator === 'not_in') {
                    $excludeBuyerIds = array_values(array_unique([...($excludeBuyerIds ?? []), ...$resolved]));
                } else {
                    $buyerIds = array_values(array_unique([...($buyerIds ?? []), ...$resolved]));
                }
            }
        }

        return new LeadScope(
            $base->organizationId,
            buyerId: $base->buyerId,
            sellerId: $base->sellerId,
            teamIds: $base->teamIds,
            orderIds: $base->orderIds,
            buyerIds: $buyerIds,
            sellerIds: $sellerIds,
            excludeBuyerIds: $excludeBuyerIds,
            excludeSellerIds: $excludeSellerIds,
        );
    }

    /**
     * @param list<Lead> $leadList
     * @return array<string, array<string, mixed>>
     */
    private function grains(string $organizationId, array $leadList): array
    {
        $orderIds = [];
        foreach ($leadList as $lead) {
            $orderId = $lead->getOrderId();
            if ($orderId !== null && $orderId !== '') {
                $orderIds[$orderId] = $orderId;
            }
        }
        if ($orderIds === []) {
            return [];
        }
        $presetIds = [];
        $orders = [];
        foreach ($this->orders->findByIds($organizationId, array_values($orderIds)) as $order) {
            $orders[$order->getId()] = $order;
            $presetIds[$order->getPresetId()] = $order->getPresetId();
        }
        $presets = [];
        foreach ($this->presets->findByIds($organizationId, array_values($presetIds)) as $preset) {
            $presets[$preset->getId()] = $preset;
        }
        $grains = [];
        foreach ($orders as $order) {
            $preset = $presets[$order->getPresetId()] ?? null;
            $grains[$order->getId()] = [
                'id' => $order->getId(),
                'presetId' => $order->getPresetId(),
                'paymentModel' => $order->getPaymentModel(),
                'geo' => $order->getGeo(),
                'vertical' => $preset?->getVertical() ?? '',
                'trafficSource' => $preset?->getTrafficSource() ?? '',
                'age' => $preset?->getAge() ?? '',
                'gender' => $preset?->getGender() ?? '',
                'priceCents' => $order->getPriceCents(),
            ];
        }

        return $grains;
    }

    /**
     * @param array<string, array<string, mixed>> $grains
     */
    private function rows(Seat $seat, array $leadList, array $emails, array $paid, array $grains = []): array
    {
        $user = $seat->getAccount();
        $overlay = $user->getRole() === UserRole::Admin
            ? $this->liveInject->overlayByLeadUuids(array_map(static fn (Lead $lead): string => $lead->getUuid(), $leadList))
            : [];
        $reasons = $this->reasons($leadList);
        $placements = $this->placements->forLeads(array_map(static fn (Lead $lead): string => $lead->getUuid(), $leadList));
        $rows = [];
        foreach ($leadList as $lead) {
            $rows[] = $this->row(
                $lead,
                $emails,
                $seat,
                $this->splitFor($lead, $placements[$lead->getUuid()] ?? null),
                $paid[$lead->getUuid()] ?? null,
                $overlay[$lead->getUuid()] ?? null,
                $reasons[$lead->getUuid()] ?? '',
                $grains[$lead->getOrderId() ?? ''] ?? null,
            );
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function emailsOf(string $organizationId, UserRole $role): array
    {
        $emails = [];
        foreach ($this->users->findByOrganization($organizationId) as $member) {
            if ($member->getRole() === $role) {
                $emails[] = $member->getEmail();
            }
        }
        sort($emails);

        return $emails;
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

        $grains = $this->grains($user->getOrganizationId(), [$lead]);

        return $this->row(
            $lead,
            $this->emails($user->getOrganizationId()),
            $seat,
            $this->splitFor($lead, $this->placements->findByLead($lead->getUuid())),
            $this->payouts->ofLead($uuid),
            $overlay,
            $this->reasons([$lead])[$uuid] ?? '',
            $grains[$lead->getOrderId() ?? ''] ?? null,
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
     * @param ?array<string, mixed> $order
     * @return array<string, mixed>
     */
    private function row(
        Lead $lead,
        array $emails,
        Seat $seat,
        SaleSplit $split,
        ?int $paidCents,
        ?array $inject = null,
        string $rejectReason = '',
        ?array $order = null,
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
            'order' => $order,
            'isDelivered' => $lead->isDelivered(),
            'deliveryError' => $lead->hasDeliveryError(),
            'clientStatus' => $lead->getClientStatus(),
            'clientDeposit' => $lead->hasClientDeposit(),
            'clientRejected' => $lead->isClientRejected(),
            'rejectReason' => $rejectReason,
        ];

        $row['buyerNetCents'] = $paidCents ?? $split->buyerNetCents;
        $row['paid'] = $paidCents !== null;

        if ($sellerId !== null && $viewer->getRole() === UserRole::Partner) {
            $row['partnerPriceCents'] = $split->partnerPaysCents;
        }
        if ($sellerId !== null && $viewer->getRole() !== UserRole::Partner) {
            $row['soldForCents'] = $split->partnerPaysCents;
            $row['platformFeeCents'] = $paidCents === null ? $split->feeCents : $split->partnerPaysCents - $paidCents;
        }
        if ($viewer->getRole() === UserRole::Admin) {
            if ($inject !== null) {
                $row['liveInjectStatus'] = $inject['status'];
                $row['liveInjectDueAt'] = (new \DateTimeImmutable($inject['due_at']))->format(DATE_ATOM);
                $row['liveInjectOrderId'] = $inject['order_id'];
            }
        }

        return $this->redact($row, $seat);
    }

    private function splitFor(Lead $lead, ?Placement $placement): SaleSplit
    {
        $catalog = $lead->getPriceCents();
        $sellerId = $lead->getSellerId();
        if ($placement instanceof Placement && $placement->hasSplit()) {
            return SaleSplit::stored($catalog, (int) $placement->getPartnerPaysCents(), (int) $placement->getPlatformFeeCents());
        }
        if ($sellerId === null) {
            return SaleSplit::of($catalog, 0, $this->markup->forOrganization($lead->getOrganizationId())->getPercent());
        }
        if ($placement instanceof Placement && $placement->isCharged()) {
            return $this->markup->legacySplit($lead->getOrganizationId(), $sellerId, $catalog);
        }

        return $this->markup->quote($lead->getOrganizationId(), $sellerId, $lead->getBuyerId(), $catalog);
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