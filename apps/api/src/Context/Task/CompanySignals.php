<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\Company\Company;
use App\Context\Company\CompanyIntegration;
use App\Context\Company\CompanyLookup;
use App\Context\Company\CompanyReach;
use App\Context\Company\Millis;
use App\Context\Company\PipelineStore;
use App\Context\Organization\Organization;
use App\Context\Report\MoneyDays;
use App\Context\Report\ReportWindows;
use App\Context\User\AccountStatus;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use Doctrine\Common\Collections\Collection;

final readonly class CompanySignals
{
    private const string WORKING_STAGE = 'active';
    private const int DAY = 86_400_000;
    private const int SPEND_DAYS = 7;

    public function __construct(
        private UserRepository $users,
        private CompanyLookup $lookup,
        private CompanyIntegration $integration,
        private CompanyReach $reach,
        private PipelineStore $pipelines,
        private MoneyDays $money,
        private ReportWindows $windows,
        private Millis $millis,
        private SignalWords $words,
        private Clock $clock,
    ) {}

    /**
     * @param Collection<int, Company> $companies
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    public function of(Organization $organization, Collection $companies, array $cards): array
    {
        $users = [];
        foreach ($this->users->findByOrganization($organization->getId()) as $user) {
            $users[$user->getId()] = $user;
        }
        $crm = $this->integration->crmByAccount($organization->getId());
        $reach = $this->reach->byAccount($organization->getId());
        $spend = $this->dailySpend($organization->getId());
        $signals = [];
        foreach ($companies as $company) {
            $account = $users[(string) $company->getAccountId()] ?? null;
            if ($account?->getStatus() === AccountStatus::Blocked) {
                continue;
            }
            $card = $cards[$this->lookup->frontId($company)];
            $signals[] = $this->stuck($organization, $company, $card);
            if ($account === null) {
                continue;
            }
            $signals[] = $this->failingCrm($card, $crm[$account->getId()] ?? null);
            if ($account->getStatus() === AccountStatus::Active) {
                $signals[] = $this->lowBalance($card, $account, $spend[$account->getId()] ?? 0);
                $signals[] = $this->silent($company, $card, $reach[$account->getId()]['lastLeadAt'] ?? null);
            }
        }

        return array_values(array_filter($signals));
    }

    /**
     * @param array<string, mixed>|null $crm
     */
    private function failingCrm(SignalCompany $card, ?array $crm): ?Signal
    {
        if (($crm['state'] ?? '') !== 'failing') {
            return null;
        }

        return new Signal(
            TaskKind::CrmFailing,
            $card->id,
            true,
            'CRM does not accept leads',
            (string) ($crm['lastError'] ?? ''),
            '/deliveries?status=failed&partner=' . $card->id,
            $card,
        );
    }

    private function lowBalance(SignalCompany $card, User $account, int $daily): ?Signal
    {
        $balance = $account->getBalance()->cents();
        if ($account->getRole() !== UserRole::Partner || $daily <= 0 || $balance >= $daily) {
            return null;
        }

        return new Signal(
            TaskKind::LowBalance,
            $card->id,
            true,
            'Less than a day of money left',
            $balance <= 0
                ? 'The balance is empty'
                : sprintf('%s left, about %s at the usual pace', $this->words->dollars($balance), $this->words->span((int) ($balance / $daily * self::DAY))),
            '/companies?account=' . $card->id,
            $card,
        );
    }

    private function silent(Company $company, SignalCompany $card, ?int $lastLeadAt): ?Signal
    {
        $idle = $lastLeadAt === null ? 0 : $this->now() - $lastLeadAt;
        if ($company->getStage() !== self::WORKING_STAGE || $idle <= self::DAY) {
            return null;
        }
        $partner = $company->getRole() === UserRole::Partner;

        return new Signal(
            TaskKind::Silent,
            $card->id,
            false,
            $partner ? 'Stopped buying' : 'Stopped sending leads',
            sprintf('%s %s ago', $partner ? 'Last purchase' : 'Last lead', $this->words->span($idle)),
            '/companies?account=' . $card->id,
            $card,
        );
    }

    private function stuck(Organization $organization, Company $company, SignalCompany $card): ?Signal
    {
        if ($company->getStage() === PipelineStore::STALLED) {
            return null;
        }
        foreach ($this->pipelines->stages($organization, $company->getRole()) as $stage) {
            $days = intdiv($this->now() - $this->millis->of($company->getStageSince()), self::DAY);
            if ($stage['id'] === $company->getStage() && $stage['stallDays'] > 0 && $days > $stage['stallDays']) {
                return new Signal(
                    TaskKind::StuckStage,
                    $card->id,
                    false,
                    'Stuck at ' . $stage['title'],
                    sprintf('%d days at this stage, the limit is %d', $days, $stage['stallDays']),
                    $company->getAccountId() === null
                        ? '/pipeline?stuck=1&type=' . ($company->getRole() === UserRole::Partner ? 'partner' : 'affiliate')
                        : '/companies?account=' . $card->id,
                    $card,
                );
            }
        }

        return null;
    }

    /**
     * @return array<string, int> average cents a day by account id, today is not counted
     */
    private function dailySpend(string $organizationId): array
    {
        $window = $this->windows->ofDays(self::SPEND_DAYS + 1, 'UTC');
        $today = $window->toMs() - $window->toMs() % self::DAY;
        $total = [];
        foreach ($this->money->of($organizationId, $window) as $day) {
            if ($day->day < $today) {
                $total[$day->accountId] = ($total[$day->accountId] ?? 0) + $day->chargedCents;
            }
        }

        return array_map(static fn (int $cents): int => intdiv($cents, self::SPEND_DAYS), $total);
    }

    private function now(): int
    {
        return $this->millis->of($this->clock->now());
    }
}
