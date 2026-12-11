<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminRole;
use App\Context\Company\CompanyMissingException;
use App\Context\Team\Seat;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;

final readonly class OrderOwners
{
    public function __construct(
        private AdminGate $gate,
        private UserRepository $users,
    ) {}

    public function seatFor(Seat $seat, ?string $partnerId): Seat
    {
        if ($partnerId === null) {
            return $seat;
        }
        $admin = $this->gate->require($seat->getAccount(), AdminRole::Accounts);
        $partner = $this->users->findByPK($partnerId);
        if (
            !$partner instanceof User
            || $partner->getRole() !== UserRole::Partner
            || $partner->getOrganizationId() !== $admin->getOrganizationId()
        ) {
            throw new CompanyMissingException();
        }

        return new Seat($partner, null, $admin);
    }
}
