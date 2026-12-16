<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Organization\Organization;
use App\Context\Organization\OrganizationRepository;

/**
 * Soft-expires in-stock leads that reached the org shelf horizon and cancels
 * their scheduled live inject. Driven by cron:leads:expire-stock (Ofelia hourly).
 */
final readonly class LeadShelfExpiry
{
    public function __construct(
        private OrganizationRepository $organizations,
        private LeadRepository $leads,
        private LiveDayInjectStore $liveInject,
    ) {}

    /**
     * @return array{expired: int, cancelledInject: int, organizations: int}
     */
    public function runAll(): array
    {
        $expired = 0;
        $cancelledInject = 0;
        $organizations = 0;
        foreach ($this->organizations->findAll() as $organization) {
            if (!$organization instanceof Organization) {
                continue;
            }
            $result = $this->runForOrganization($organization);
            $expired += $result['expired'];
            $cancelledInject += $result['cancelledInject'];
            $organizations += 1;
        }

        return [
            'expired' => $expired,
            'cancelledInject' => $cancelledInject,
            'organizations' => $organizations,
        ];
    }

    /**
     * @return array{expired: int, cancelledInject: int, horizonMinutes: int}
     */
    public function runForOrganization(Organization $organization): array
    {
        $horizonMinutes = $organization->getShelfAgePolicy()->horizonMinutes;
        $organizationId = $organization->getId();
        $staleScheduled = $this->leads->inStockUuidsPastHorizon(
            $organizationId,
            $this->liveInject->scheduledLeadUuids($organizationId),
            $horizonMinutes,
        );
        $cancelledInject = $this->liveInject->cancelScheduledForLeadUuids($organizationId, $staleScheduled);
        $expired = $this->leads->expireInStockPastHorizon($organizationId, $horizonMinutes);

        return [
            'expired' => $expired,
            'cancelledInject' => $cancelledInject,
            'horizonMinutes' => $horizonMinutes,
        ];
    }
}
