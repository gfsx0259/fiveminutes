<?php

declare(strict_types=1);

namespace App\Context\Team;

use App\Clock;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DateTimeInterface;

final readonly class TeamAssets
{
    public function __construct(
        private TeamUnitRepository $units,
        private TeamAssetRepository $assets,
        private TeamJournal $journal,
        private EntityManagerInterface $entityManager,
        private Clock $clock,
    ) {}

    /**
     * @return array<string, true>|null
     */
    public function visibleIds(Seat $seat, AssetKind $kind): ?array
    {
        if ($seat->unitId() === null) {
            return null;
        }

        $accountId = $seat->getAccount()->getId();

        return array_fill_keys($this->assets->idsIn($accountId, $kind, $this->reachable($seat)), true);
    }

    /**
     * @return list<string>
     */
    public function reachable(Seat $seat): array
    {
        return array_map(
            static fn (TeamUnit $unit): string => $unit->getId(),
            $this->units->treeOf($seat->getAccount()->getId())->within($seat->unitId()),
        );
    }

    public function sees(Seat $seat, AssetKind $kind, ?string $id): bool
    {
        $visible = $this->visibleIds($seat, $kind);

        return $visible === null || ($id !== null && isset($visible[$id]));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function present(Seat $seat, AssetKind $kind, array $rows): array
    {
        $account = $seat->getAccount();
        if (TeamProfile::forAccount($account) === null) {
            return $rows;
        }

        $tree = $this->units->treeOf($account->getId());
        $assets = $this->assets->byAssetOf($account->getId(), $kind);
        $visible = [];
        foreach ($rows as $row) {
            $asset = $assets[(string) ($row['id'] ?? '')] ?? null;
            if (!$tree->covers($seat->unitId(), $asset?->getUnitId())) {
                continue;
            }
            $row['teamId'] = $asset?->getUnitId();
            $row['openedBy'] = $asset?->getOpenedBy();
            $visible[] = $row;
        }

        return $visible;
    }

    public function unitForNew(Seat $seat, ?string $requested, AssetKind $kind): ?string
    {
        $unitId = $requested ?? $seat->unitId();
        $tree = $this->units->treeOf($seat->getAccount()->getId());
        if (!$tree->reaches($seat->unitId(), $unitId)) {
            throw new TeamUnitMissingException();
        }
        if (!$tree->covers($seat->unitId(), $unitId)) {
            throw new NotTeamLeadException(sprintf('You cannot open %s above your team', $kind->noun()));
        }

        return $unitId;
    }

    /**
     * @param array<string, mixed> $details
     */
    public function place(Seat $seat, AssetKind $kind, string $id, ?string $unitId, array $details): void
    {
        $this->placeOn($seat->getAccount(), $seat->email(), $kind, $id, $unitId, $details);
    }

    /**
     * @param array<string, mixed> $details
     */
    public function placeOn(User $account, string $openedBy, AssetKind $kind, string $id, ?string $unitId, array $details): void
    {
        $now = $this->clock->now();
        $this->entityManager->persist(new TeamAsset($id, $kind->value, $account->getId(), $unitId, $openedBy, $now, $now));
        $this->journal->record($account, $openedBy, $kind->opened(), $unitId, [$kind->value => $id, ...$details]);
        $this->entityManager->run();
    }

    /**
     * @param callable(?string, callable(): void): void|null $guard
     */
    public function move(Seat $seat, AssetKind $kind, string $id, DateTimeInterface $createdAt, ?string $unitId, ?callable $guard = null): void
    {
        if (!$seat->manages()) {
            throw new NotTeamLeadException(sprintf('Only a team lead moves %s between teams', $kind->noun()));
        }

        $account = $seat->getAccount();
        $tree = $this->units->treeOf($account->getId());
        if (!$tree->reaches($seat->unitId(), $unitId)) {
            throw new TeamUnitMissingException();
        }

        $asset = $this->assets->byAssetOf($account->getId(), $kind)[$id] ?? null;
        if (!$tree->covers($seat->unitId(), $asset?->getUnitId()) || !$tree->covers($seat->unitId(), $unitId)) {
            throw new NotTeamLeadException(sprintf('You cannot move %s outside your team', $kind->noun()));
        }

        $from = $asset?->getUnitId();
        if ($from === $unitId) {
            return;
        }

        $write = function () use ($account, $asset, $id, $kind, $createdAt, $unitId, $from, $seat, $tree): void {
            $asset ??= new TeamAsset($id, $kind->value, $account->getId(), null, $account->getEmail(), $createdAt, $this->clock->now());
            $asset->moveTo($unitId, $this->clock);
            $this->entityManager->persist($asset);
            $this->journal->record($account, $seat->email(), $kind->moved(), $unitId, [
                $kind->value => $id,
                'from' => $tree->find($from)?->getName(),
                'to' => $tree->find($unitId)?->getName(),
            ]);
            $this->entityManager->run();
        };

        $guard === null ? $write() : $guard($from, $write);
    }
}
