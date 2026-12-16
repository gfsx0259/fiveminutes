<?php

declare(strict_types=1);

namespace App\Context\Identity;

use App\Context\Organization\OrganizationRepository;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Team\TeamBudget;
use App\Context\Team\TeamProfile;
use App\Context\Team\TeamUnit;
use App\Context\Team\TeamUnitRepository;
use App\Context\User\UserRole;
use Ory\Client\Model\Session;

final readonly class SessionView
{
    public function __construct(
        private OrganizationRepository $organizations,
        private TeamUnitRepository $teams,
        private TeamBudget $budget,
        private SecondFactor $secondFactor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(Session $session, Seat $seat): array
    {
        $user = $seat->getAccount();
        $actor = $seat->getImpersonator();
        $member = $seat->getMember();
        $organization = $this->organizations->findById($user->getOrganizationId());

        $impersonation = null;
        if ($actor !== null) {
            $impersonation = [
                'active' => true,
                'actor' => [
                    'id' => $actor->getId(),
                    'email' => $actor->getEmail(),
                ],
            ];
        }

        return [
            'session' => $session->jsonSerialize(),
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'role' => $user->getRole()->value,
                'balanceCents' => $user->getRole() === UserRole::Admin || !$seat->can(Permission::WalletView) || $seat->unitId() !== null
                    ? null
                    : $user->getBalance()->cents(),
                'permissions' => $seat->permissions()->values(),
                'integrationCompletedAt' => $user->getRole() === UserRole::Buyer ? $user->integrationCompletedAt() : null,
                'organization' => $organization === null ? null : [
                    'id' => $organization->getId(),
                    'name' => $organization->getName(),
                    'apex' => $organization->getApex(),
                    'markupPercent' => $organization->getMarkupPercent(),
                    'shelfAgePolicy' => $organization->shelfAgePolicyArray(),
                    'rotationAxes' => $organization->rotationAxesList(),
                    'balanceCents' => $user->getRole() === UserRole::Admin
                        ? $organization->getBalance()->cents()
                        : null,
                ],
            ],
            'member' => $member === null ? null : [
                'id' => $member->getId(),
                'email' => $member->getEmail(),
                'teamId' => $member->getUnitId(),
                'teamPath' => array_map(
                    static fn (TeamUnit $unit): string => $unit->getName(),
                    $this->teams->treeOf($user->getId())->path($member->getUnitId()),
                ),
            ],
            'budget' => $member !== null && $seat->can(Permission::WalletView) && TeamProfile::forAccount($seat->getAccount())?->hasBudget() === true
                ? $this->budget->nearest($seat)
                : null,
            'impersonation' => $impersonation,
            'secondFactor' => [
                'passed' => $this->secondFactor->isPassed($session),
                'mandatory' => $this->secondFactor->isMandatoryFor($seat),
            ],
        ];
    }
}
