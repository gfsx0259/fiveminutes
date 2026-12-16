<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\Company\CompanyRepository;
use App\Context\Organization\OrganizationRepository;
use App\Context\Team\AssetKind;
use App\Context\Team\TeamAssetRepository;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use DomainException;

final readonly class RotationDesk
{
    public function __construct(
        private OrganizationRepository $organizations,
        private PresetRepository $presets,
        private OrderRepository $orders,
        private OfferRepository $offers,
        private UserRepository $users,
        private TeamAssetRepository $assets,
        private CompanyRepository $companies,
        private RotationPicture $picture,
    ) {}

    /**
     * @return array{axes: list<string>, nodes: list<array<string, mixed>>}
     */
    public function picture(User $user, ?string $from = null, ?string $to = null): array
    {
        if ($user->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin can see the rotation');
        }

        $organization = $this->organizations->findById($user->getOrganizationId());
        if ($organization === null) {
            throw new DomainException('Organization not found');
        }

        $partners = [];
        foreach ($this->users->findByOrganization($user->getOrganizationId()) as $member) {
            if ($member->getRole() === UserRole::Partner) {
                $partners[$member->getId()] = $member;
            }
        }
        $people = new OrderPeople(
            $partners,
            $this->companies->namesByAccount($user->getOrganizationId()),
            $this->assets->openersOf(array_keys($partners), AssetKind::Order),
        );

        $axes = $organization->getRotationAxes();

        $orders = $from !== null && $to !== null
            ? $this->orders->findServiceDays($user->getOrganizationId(), $from, $to)
            : $this->orders->findByOrganization($user->getOrganizationId());
        $offers = $from !== null && $to !== null
            ? $this->offers->findCoveringDays($user->getOrganizationId(), $from, $to)
            : $this->offers->findByOrganization($user->getOrganizationId());

        return [
            'axes' => $axes->toList(),
            'nodes' => $this->picture->nodes(
                $axes,
                $this->presets->findByOrganization($user->getOrganizationId()),
                $orders,
                $people,
                $offers,
            ),
        ];
    }
}
