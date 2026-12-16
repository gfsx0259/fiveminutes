<?php

declare(strict_types=1);

namespace App\Context\Report;

use App\Context\Team\TeamAction;

final readonly class TeamActionTexts
{
    /**
     * @param array<string, scalar|null> $details
     */
    public function text(TeamAction $action, array $details): string
    {
        $email = $this->detail($details, 'email');
        $team = $this->detail($details, 'team');

        return match ($action) {
            TeamAction::TeamCreated => 'Created the team ' . $team,
            TeamAction::TeamRenamed => 'Renamed the team ' . $this->detail($details, 'from') . ' to ' . $this->detail($details, 'to'),
            TeamAction::TeamMoved => 'Moved the team ' . $team . ' inside ' . $this->place($details, 'to'),
            TeamAction::TeamDeleted => 'Deleted the team ' . $team,
            TeamAction::PersonInvited => 'Invited ' . $email . ' to ' . $team,
            TeamAction::InviteRenewed => 'Sent the invitation to ' . $email . ' again',
            TeamAction::PersonJoined => $email . ' joined the team',
            TeamAction::PersonChanged => 'Changed the access of ' . $email,
            TeamAction::PersonRemoved => 'Removed ' . $email . ' from ' . $team,
            TeamAction::OwnerChanged => 'Handed the account over to ' . $this->detail($details, 'to'),
            TeamAction::BudgetChanged => 'Changed the budget of ' . $team,
            TeamAction::BudgetAlert => 'Team budget reached ' . $this->detail($details, 'threshold') . '%: ' . $team,
            TeamAction::OrderOpened => 'Opened an order of ' . $this->detail($details, 'volume') . ' leads',
            TeamAction::OrderMoved => 'Moved an order to ' . $this->place($details, 'to'),
            TeamAction::DemandOpened => 'Opened a demand',
            TeamAction::DemandMoved => 'Moved a demand to ' . $this->place($details, 'to'),
            TeamAction::DataExported => 'Exported data',
        };
    }

    public function category(TeamAction $action): string
    {
        return match ($action) {
            TeamAction::OrderOpened, TeamAction::OrderMoved, TeamAction::DemandOpened, TeamAction::DemandMoved => 'marketplace',
            TeamAction::DataExported, TeamAction::OwnerChanged => 'security',
            default => 'accounts',
        };
    }

    /**
     * @param array<string, scalar|null> $details
     * @return list<array{field: string, from: string, to: string}>
     */
    public function changes(TeamAction $action, array $details): array
    {
        return match ($action) {
            TeamAction::TeamRenamed => [['field' => 'Team name', 'from' => $this->detail($details, 'from'), 'to' => $this->detail($details, 'to')]],
            TeamAction::TeamMoved => [['field' => 'Inside', 'from' => $this->place($details, 'from'), 'to' => $this->place($details, 'to')]],
            TeamAction::PersonChanged => array_values(array_filter([
                $this->detail($details, 'rightsBefore') !== $this->detail($details, 'rights')
                    ? ['field' => 'Rights', 'from' => $this->detail($details, 'rightsBefore'), 'to' => $this->detail($details, 'rights')]
                    : null,
                $this->detail($details, 'from') !== $this->detail($details, 'to')
                    ? ['field' => 'Team', 'from' => $this->detail($details, 'from'), 'to' => $this->detail($details, 'to')]
                    : null,
            ])),
            TeamAction::BudgetChanged => [['field' => 'Budget', 'from' => '', 'to' => '$' . number_format((float) $this->detail($details, 'budgetCents') / 100, 2) . ' per ' . $this->detail($details, 'period')]],
            default => [],
        };
    }

    /**
     * @param array<string, scalar|null> $details
     */
    private function detail(array $details, string $key): string
    {
        return trim((string) ($details[$key] ?? ''));
    }

    /**
     * @param array<string, scalar|null> $details
     */
    private function place(array $details, string $key): string
    {
        $value = $this->detail($details, $key);

        return $value === '' ? 'the whole account' : $value;
    }
}
