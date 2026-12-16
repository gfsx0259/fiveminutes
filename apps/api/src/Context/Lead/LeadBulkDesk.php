<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Team\Seat;
use App\Context\User\UserRole;
use DomainException;
use InvalidArgumentException;

/**
 * Admin bulk actions on the leads journal: cancel live inject, hide from stock.
 * Selection is either an explicit uuid list or the same filters as the journal list.
 */
final readonly class LeadBulkDesk
{
    public function __construct(
        private LeadRepository $leads,
        private LiveDayInjectStore $liveInject,
        private LeadJournal $journal,
    ) {}

    /**
     * @return array{cancelled: int}
     */
    public function cancelInject(Seat $seat, LeadBulkSelection $selection): array
    {
        $this->requireAdmin($seat);
        $uuids = $this->resolveUuids($seat, $selection);

        return [
            'cancelled' => $this->liveInject->cancelScheduledForLeadUuids(
                $seat->getAccount()->getOrganizationId(),
                $uuids,
            ),
        ];
    }

    /**
     * Soft-expire in-stock leads (status → expired) and cancel any scheduled inject.
     *
     * @return array{hidden: int, cancelledInject: int}
     */
    public function hideFromStock(Seat $seat, LeadBulkSelection $selection): array
    {
        $this->requireAdmin($seat);
        $organizationId = $seat->getAccount()->getOrganizationId();
        $uuids = $this->resolveUuids($seat, $selection);
        $cancelledInject = $this->liveInject->cancelScheduledForLeadUuids($organizationId, $uuids);
        $hidden = $this->leads->expireInStockByUuids($organizationId, $uuids);

        return [
            'hidden' => $hidden,
            'cancelledInject' => $cancelledInject,
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveUuids(Seat $seat, LeadBulkSelection $selection): array
    {
        if (!$selection->matchAll()) {
            $uuids = $selection->uuids ?? [];
            if ($uuids === []) {
                throw new InvalidArgumentException('uuids must contain at least one lead id');
            }

            return $uuids;
        }
        $query = $selection->filters;
        if ($query === null) {
            return [];
        }
        $scope = $this->journal->scopeForFilters($seat, $query, $selection->partnerEmail, $selection->affiliateEmail);
        if ($scope === null) {
            return [];
        }

        return $this->leads->listUuids($scope, $query, LeadBulkSelection::MAX);
    }

    private function requireAdmin(Seat $seat): void
    {
        if ($seat->getAccount()->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can run lead bulk actions');
        }
    }
}
