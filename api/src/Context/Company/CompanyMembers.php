<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Context\Identity\KratosAdmin;
use App\Context\Team\Member;
use App\Context\Team\MemberRepository;
use App\Context\Team\Permission;
use App\Context\Team\TeamProfile;
use App\Context\Team\TeamRole;
use App\Context\Team\TeamUnitRepository;
use App\Context\User\User;
use Doctrine\Common\Collections\Collection;

final readonly class CompanyMembers
{
    private const string WHOLE = 'Account';

    public function __construct(
        private MemberRepository $members,
        private TeamUnitRepository $units,
        private KratosAdmin $kratos,
    ) {}

    /**
     * @param Collection<int, User> $accounts
     * @return array<string, list<array<string, mixed>>> the owner and the team of every account, by account id
     */
    public function byAccount(string $organizationId, Collection $accounts): array
    {
        $names = [];
        foreach ($this->units->findByOrganization($organizationId) as $unit) {
            $names[$unit->getId()] = $unit->getName();
        }
        $members = [];
        foreach ($this->members->findByOrganization($organizationId) as $member) {
            $members[$member->getAccountId()][] = $member;
        }

        $identityIds = [];
        foreach ($accounts as $account) {
            $identityIds[] = (string) $account->getIdentityId();
            foreach ($members[$account->getId()] ?? [] as $member) {
                $identityIds[] = (string) $member->getIdentityId();
            }
        }
        $facts = $this->kratos->roster(array_values(array_filter($identityIds)));

        $result = [];
        $labels = [];
        foreach ($accounts as $account) {
            $result[$account->getId()] = [
                $this->person($account->getId(), $account->getEmail(), 'Owner', self::WHOLE, $facts[(string) $account->getIdentityId()] ?? null),
            ];
            $profile = TeamProfile::forAccount($account);
            $titles = $profile === null ? [] : ($labels[$profile->value] ??= $this->labels($profile));
            foreach ($members[$account->getId()] ?? [] as $member) {
                $result[$account->getId()][] = $this->person(
                    $member->getId(),
                    $member->getEmail(),
                    $this->title($titles, $member),
                    $member->getUnitId() === null ? self::WHOLE : ($names[$member->getUnitId()] ?? self::WHOLE),
                    $facts[(string) $member->getIdentityId()] ?? null,
                );
            }
        }

        return $result;
    }

    /**
     * @param array{twoFactor: bool, lastSeenAt: int|null}|null $fact
     * @return array<string, mixed>
     */
    public function person(string $id, string $email, string $role, string $team, ?array $fact): array
    {
        return [
            'id' => $id,
            'email' => $email,
            'role' => $role,
            'team' => $team,
            'lastSeenAt' => $fact['lastSeenAt'] ?? null,
            'twoFactor' => $fact['twoFactor'] ?? false,
        ];
    }

    /**
     * @param array<string, string> $titles
     */
    private function title(array $titles, Member $member): string
    {
        $values = $member->getPermissions()->values();
        sort($values);

        return $titles[implode(',', $values)]
            ?? ($member->getPermissions()->allows(Permission::LeadsManage) ? 'Editor' : 'Viewer');
    }

    /**
     * @return array<string, string>
     */
    private function labels(TeamProfile $profile): array
    {
        $titles = [];
        foreach (TeamRole::cases() as $role) {
            $values = $profile->rights($role)->values();
            sort($values);
            $titles[implode(',', $values)] ??= $role->label();
        }

        return $titles;
    }
}
