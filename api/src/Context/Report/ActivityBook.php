<?php

declare(strict_types=1);

namespace App\Context\Report;

use App\Context\Admin\AdminEvent;
use App\Context\Admin\AdminEventRepository;
use App\Context\Team\TeamAction;
use Cycle\Database\DatabaseProviderInterface;
use JsonException;
use ValueError;

final readonly class ActivityBook
{
    public const int LIMIT = 1000;

    public function __construct(
        private AdminEventRepository $events,
        private DatabaseProviderInterface $db,
        private ActivityTargets $targets,
        private TeamActionTexts $texts,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function events(string $organizationId, ReportWindow $window): array
    {
        $rows = [];
        foreach ($this->events->since($organizationId, $window->from, self::LIMIT) as $event) {
            $rows[] = $this->adminRow($event);
        }
        foreach ($this->teamRows($organizationId, $window) as $row) {
            $rows[] = $row;
        }
        foreach ($this->fundsRows($organizationId, $window) as $row) {
            $rows[] = $row;
        }

        usort($rows, static fn (array $left, array $right): int => [$right['at'], $right['id']] <=> [$left['at'], $left['id']]);

        return array_slice($rows, 0, self::LIMIT);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminRow(AdminEvent $event): array
    {
        $target = $event->getTarget();

        return [
            'id' => $event->getId(),
            'at' => (int) $event->getCreatedAt()->format('Uv'),
            'actor' => $event->getActor(),
            'actorKind' => $event->getActorKind(),
            'asAccount' => $event->getAsAccount(),
            'category' => $event->getCategory(),
            'text' => $event->getMessage(),
            'target' => $target === null ? null : $this->targets->payload($target),
            'changes' => $event->getChanges(),
            'ip' => $event->getIp(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function teamRows(string $organizationId, ReportWindow $window): array
    {
        $found = $this->db->database()->query(
            "SELECT e.id::text AS id, (extract(epoch FROM e.created_at) * 1000)::bigint AS at_ms, e.actor, e.action, e.details::text AS details,
                    u.id::text AS account_id, u.role::text AS role, coalesce(nullif(c.name, ''), nullif(u.name, ''), u.email) AS label
             FROM team_events e
             JOIN users u ON u.id = e.account_id
             LEFT JOIN companies c ON c.account_id = u.id
             WHERE u.organization_id = ? AND e.created_at >= ?
             ORDER BY e.created_at DESC
             LIMIT ?",
            [$organizationId, $window->from, self::LIMIT],
        )->fetchAll();

        $rows = [];
        foreach ($found as $row) {
            try {
                $action = TeamAction::from((string) $row['action']);
            } catch (ValueError) {
                continue;
            }
            $details = $this->details((string) $row['details']);
            $system = (string) $row['actor'] === 'Rider';
            $rows[] = [
                'id' => (string) $row['id'],
                'at' => (int) $row['at_ms'],
                'actor' => $system ? 'System' : (string) $row['actor'],
                'actorKind' => $system ? 'system' : (string) $row['role'],
                'asAccount' => null,
                'category' => $this->texts->category($action),
                'text' => $this->texts->text($action, $details),
                'target' => ['kind' => 'account', 'id' => (string) $row['account_id'], 'label' => (string) $row['label'], 'path' => $this->targets->path('account', (string) $row['account_id'])],
                'changes' => $this->texts->changes($action, $details),
                'ip' => null,
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fundsRows(string $organizationId, ReportWindow $window): array
    {
        $found = $this->db->database()->query(
            "SELECT f.id::text AS id, (extract(epoch FROM f.resolved_at) * 1000)::bigint AS at_ms, f.kind, f.status, f.amount_cents, f.settled_cents,
                    coalesce(f.resolved_by, f.requested_by) AS actor, u.id::text AS account_id, u.role::text AS role,
                    coalesce(nullif(c.name, ''), nullif(u.name, ''), u.email) AS label, f.wallet_id::text AS wallet_id
             FROM funds_requests f
             JOIN users u ON u.id = f.account_id
             LEFT JOIN companies c ON c.account_id = u.id
             WHERE f.organization_id = ? AND f.resolved_at >= ? AND f.status IN ('completed', 'rejected', 'cancelled')
               AND NOT EXISTS (SELECT 1 FROM admin_events a WHERE a.target_kind = 'request' AND a.target_id = f.id::text)
             ORDER BY f.resolved_at DESC
             LIMIT ?",
            [$organizationId, $window->from, self::LIMIT],
        )->fetchAll();

        $rows = [];
        foreach ($found as $row) {
            $cancelled = (string) $row['status'] === 'cancelled';
            $cents = (int) ($row['settled_cents'] ?? $row['amount_cents']);
            $rows[] = [
                'id' => 'funds-' . $row['id'],
                'at' => (int) $row['at_ms'],
                'actor' => (string) $row['actor'],
                'actorKind' => $cancelled ? (string) $row['role'] : 'admin',
                'asAccount' => null,
                'category' => 'money',
                'text' => $this->fundsText((string) $row['kind'], (string) $row['status'], $cents),
                'target' => $row['wallet_id'] === null
                    ? ['kind' => 'account', 'id' => (string) $row['account_id'], 'label' => (string) $row['label'], 'path' => $this->targets->path('account', (string) $row['account_id'])]
                    : ['kind' => 'wallet', 'id' => (string) $row['wallet_id'], 'label' => (string) $row['label'], 'path' => $this->targets->path('wallet', (string) $row['wallet_id'])],
                'changes' => [],
                'ip' => null,
            ];
        }

        return $rows;
    }

    private function fundsText(string $kind, string $status, int $cents): string
    {
        $amount = '$' . number_format($cents / 100, 2);
        $deposit = $kind === 'deposit';

        return match ($status) {
            'completed' => $deposit ? 'Approved a top-up of ' . $amount : 'Marked a withdrawal of ' . $amount . ' as paid',
            'rejected' => 'Rejected a ' . ($deposit ? 'top-up' : 'withdrawal') . ' request of ' . $amount,
            default => 'Cancelled a ' . ($deposit ? 'top-up' : 'withdrawal') . ' request of ' . $amount,
        };
    }

    /**
     * @return array<string, scalar|null>
     */
    private function details(string $json): array
    {
        try {
            $decoded = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? $decoded : [];
    }
}
