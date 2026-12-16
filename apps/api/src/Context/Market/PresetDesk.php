<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Admin\AdminRole;
use App\Context\Lead\LeadRepository;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class PresetDesk
{
    public function __construct(
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private PresetRepository $presets,
        private OrderRepository $orders,
        private OfferRepository $offers,
        private LeadRepository $leads,
        private EntityManagerInterface $entityManager,
        private AdminGate $gate,
        private AdminJournal $journal,
    ) {}

    public function open(
        User $admin,
        string $country,
        string $trafficSource,
        string $age,
        string $gender,
        string $vertical,
        string $paymentModel,
        int $cr,
        int $basePriceCents,
    ): Preset {
        $this->gate->require($admin, AdminRole::Presets);

        $preset = new Preset(
            $this->uuids->uuid4()->toString(),
            $admin->getOrganizationId(),
            $admin->getId(),
            $country,
            $trafficSource,
            $age,
            $gender,
            $vertical,
            $paymentModel,
            $cr,
            $basePriceCents,
            $this->clock->now(),
        );
        $this->journal->record(
            $admin,
            EventCategory::Marketplace,
            'Created a preset',
            new EventTarget('preset', $preset->getId(), $this->title($preset)),
            [['field' => 'Base price', 'from' => '—', 'to' => '$' . number_format($basePriceCents / 100, 2)]],
        );
        $this->entityManager->persist($preset);
        $this->entityManager->run();

        return $preset;
    }

    /**
     * Create a preset from a Review lead and stamp every unmatched lead in that vertical.
     *
     * @return array{preset: Preset, stamped: int}
     */
    public function openFromReview(
        User $admin,
        string $country,
        string $trafficSource,
        string $age,
        string $gender,
        string $vertical,
        string $paymentModel,
        int $cr,
        int $basePriceCents,
    ): array {
        $preset = $this->open(
            $admin,
            $country,
            $trafficSource,
            $age,
            $gender,
            $vertical,
            $paymentModel,
            $cr,
            $basePriceCents,
        );

        $now = $this->clock->now();
        $stamped = 0;
        foreach ($this->leads->findReviewUnmatched($admin->getOrganizationId(), $vertical) as $lead) {
            $this->leads->add(
                $lead
                    ->withPreset($preset->getId())
                    ->withCreatedAt($lead->getCreatedAt(), $now),
            );
            ++$stamped;
        }

        return ['preset' => $preset, 'stamped' => $stamped];
    }

    public function remove(User $admin, string $id): void
    {
        $preset = $this->owned($admin, $id);

        if ($this->orders->select()->where(['presetId' => $id])->limit(1)->fetchOne() !== null) {
            throw new DomainException('This preset is in use: it has orders and cannot be removed, archive it instead');
        }
        if ($this->offers->select()->where(['presetId' => $id])->limit(1)->fetchOne() !== null) {
            throw new DomainException('This preset is in use: it has offers and cannot be removed, archive it instead');
        }

        $this->journal->record($admin, EventCategory::Marketplace, 'Deleted a preset', new EventTarget('preset', $preset->getId(), $this->title($preset)));
        $this->entityManager->delete($preset);
        $this->entityManager->run();
    }

    public function update(User $admin, string $id, int $basePriceCents, int $cr): Preset
    {
        $preset = $this->owned($admin, $id);
        $preset->reprice($basePriceCents, $cr);
        $this->entityManager->persist($preset);
        $this->entityManager->run();

        return $preset;
    }

    public function archive(User $admin, string $id): Preset
    {
        $preset = $this->owned($admin, $id);
        $preset->archive($this->clock);
        $this->entityManager->persist($preset);
        $this->entityManager->run();

        return $preset;
    }

    public function restore(User $admin, string $id): Preset
    {
        $preset = $this->owned($admin, $id);
        $preset->restore();
        $this->entityManager->persist($preset);
        $this->entityManager->run();

        return $preset;
    }

    private function owned(User $admin, string $id): Preset
    {
        $this->gate->require($admin, AdminRole::Presets);
        $preset = $this->presets->findById($id);
        if (!$preset instanceof Preset || $preset->getOrganizationId() !== $admin->getOrganizationId()) {
            throw new PresetMissingException('Preset not found');
        }

        return $preset;
    }

    private function title(Preset $preset): string
    {
        return ucfirst($preset->getVertical()) . ' ' . $preset->getCountry() . ' ' . strtoupper($preset->getPaymentModel());
    }
}
