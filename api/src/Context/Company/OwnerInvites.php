<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Notice\InviteNotSentException;
use App\Context\Notice\Notifier;
use App\Context\Organization\OrganizationRepository;
use App\Context\User\UserRole;
use DomainException;

final readonly class OwnerInvites
{
    public function __construct(
        private OrganizationRepository $organizations,
        private Notifier $notifier,
    ) {}

    public function send(string $organizationId, string $email, UserRole $role, string $name, string $invitedBy): void
    {
        $organization = $this->organizations->findById($organizationId) ?? throw new DomainException('Organization not found');
        $apex = $organization->getApex();
        $link = sprintf('https://id.%s/auth/registration?return_to=%s', $apex, rawurlencode(sprintf('https://%s.%s/', $role->value, $apex)));
        $where = $role === UserRole::Admin ? 'the admin panel of ' . $organization->getName() : $organization->getName();
        $sent = $this->notifier->mail(
            $email,
            sprintf('You are invited to %s on Rider', $where),
            implode("\n\n", array_filter([
                $name === '' ? 'Hello,' : sprintf('Hello, %s.', $name),
                sprintf('%s invited you to %s.', $invitedBy, $where),
                sprintf('Sign up with this e-mail address to start: %s', $link),
            ])),
        );
        if (!$sent) {
            throw new InviteNotSentException($email, $role === UserRole::Admin ? 'Cancel the invitation and add the manager again.' : 'Resend it from the company card.');
        }
    }
}
