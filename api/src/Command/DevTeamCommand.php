<?php

declare(strict_types=1);

namespace App\Command;

use App\Context\Organization\OrganizationRepository;
use App\Context\Team\BudgetPeriod;
use App\Context\Team\MemberRepository;
use App\Context\Team\Seat;
use App\Context\Team\TeamBudget;
use App\Context\Team\TeamDesk;
use App\Context\Team\TeamProfile;
use App\Context\Team\TeamRole;
use App\Context\Team\TeamTree;
use App\Context\Team\TeamUnit;
use App\Context\User\User;
use App\Context\User\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('dev:team', 'Builds a demo team tree for the partner or the buyer of an organization')]
final class DevTeamCommand extends Command
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly UserRepository $users,
        private readonly MemberRepository $members,
        private readonly TeamDesk $team,
        private readonly TeamBudget $budget,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apex', null, InputOption::VALUE_REQUIRED, 'Organization apex', 'marshall.io');
        $this->addOption('cabinet', null, InputOption::VALUE_REQUIRED, 'partner or buyer', TeamProfile::Partner->value);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apex = (string) $input->getOption('apex');
        $profile = TeamProfile::tryFrom((string) $input->getOption('cabinet'));
        $organization = $this->organizations->findByApex($apex);
        $account = $profile === null ? null : $this->users->findByEmail($profile->cabinet() . '@' . $apex);
        if ($profile === null || $organization === null || !$account instanceof User) {
            $output->writeln('Pass --cabinet=partner or buyer whose account has signed up on ' . $apex);

            return Command::FAILURE;
        }

        $owner = new Seat($account);
        $invites = $profile === TeamProfile::Partner ? $this->partner($owner, $apex) : $this->buyer($owner, $apex);
        foreach ($invites as [$email, $unit, $role]) {
            if ($this->members->findByEmail($email) === null) {
                $this->team->invite($owner, $unit?->getId(), $email, $profile->rights($role));
                $output->writeln(sprintf('invite %s %s', $email, $role->label()));
            }
        }

        $output->writeln(sprintf('team ready for %s@%s', $profile->cabinet(), $apex));

        return Command::SUCCESS;
    }

    /**
     * @return list<array{0: string, 1: ?TeamUnit, 2: TeamRole}>
     */
    private function partner(Seat $owner, string $apex): array
    {
        $crypto = $this->unit($owner, null, 'Crypto');
        $cryptoEu = $this->unit($owner, $crypto->getId(), 'Crypto EU');
        $gambling = $this->unit($owner, null, 'Gambling');
        $this->budget->limit($owner, $crypto->getId(), 1_000_000, BudgetPeriod::Month);
        $this->budget->limit($owner, $cryptoEu->getId(), 400_000, BudgetPeriod::Week);

        return [
            ['lead.crypto@' . $apex, $crypto, TeamRole::Full],
            ['buyer.eu@' . $apex, $cryptoEu, TeamRole::Edit],
            ['finance@' . $apex, null, TeamRole::Finance],
            ['buyer.gambling@' . $apex, $gambling, TeamRole::Edit],
        ];
    }

    /**
     * @return list<array{0: string, 1: ?TeamUnit, 2: TeamRole}>
     */
    private function buyer(Seat $owner, string $apex): array
    {
        $facebook = $this->unit($owner, null, 'Facebook');
        $facebookEu = $this->unit($owner, $facebook->getId(), 'Facebook EU');
        $google = $this->unit($owner, null, 'Google');

        return [
            ['media.lead@' . $apex, $facebook, TeamRole::Full],
            ['fb.eu@' . $apex, $facebookEu, TeamRole::Edit],
            ['payouts@' . $apex, null, TeamRole::Finance],
            ['google.buyer@' . $apex, $google, TeamRole::Edit],
        ];
    }

    private function unit(Seat $owner, ?string $parentId, string $name): TeamUnit
    {
        $existing = $this->find($this->team->tree($owner), $parentId, $name);

        return $existing ?? $this->team->createUnit($owner, $parentId, $name);
    }

    private function find(TeamTree $tree, ?string $parentId, string $name): ?TeamUnit
    {
        foreach ($tree->children($parentId) as $unit) {
            if (mb_strtolower($unit->getName()) === mb_strtolower($name)) {
                return $unit;
            }
        }

        return null;
    }
}
