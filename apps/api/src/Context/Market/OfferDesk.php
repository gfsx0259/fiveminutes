<?php

declare(strict_types=1);

namespace App\Context\Market;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Company\Company;
use App\Context\Company\CompanyRepository;
use App\Context\Company\CompanyStages;
use App\Context\Company\StageMove;
use App\Context\Company\StageMoveRepository;
use App\Context\Notice\NoticeKind;
use App\Context\Notice\Notifier;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class OfferDesk
{
    private const string DEFAULT_REJECTION = 'Declined by the team';
    private const string FIRST_TRAFFIC = 'first_traffic';
    private const array BEFORE_TRAFFIC = ['kyc', 'invited', 'api'];

    public function __construct(
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private PresetRepository $presets,
        private OfferRepository $offers,
        private EntityManagerInterface $entityManager,
        private AdminGate $gate,
        private AdminJournal $journal,
        private Notifier $notifier,
        private CompanyRepository $companies,
        private CompanyStages $stages,
        private StageMoveRepository $moves,
        private UserRepository $users,
    ) {}

    public function open(
        User $buyer,
        string $presetId,
        string $geo,
        int $volume,
        bool $stock,
        ?DateTimeImmutable $serviceOn,
    ): Offer {
        if ($buyer->getRole() !== UserRole::Buyer) {
            throw new DomainException('Only an affiliate can open an offer');
        }
        $preset = $this->presets->findById($presetId);
        if (!$preset instanceof Preset || $preset->getOrganizationId() !== $buyer->getOrganizationId()) {
            throw new PresetMissingException('Preset was not found');
        }
        $preset->assertOpen();
        if ($geo !== $preset->getCountry()) {
            throw new InvalidArgumentException('Geo must be the preset country');
        }

        $offer = new Offer(
            $this->uuids->uuid4()->toString(),
            $buyer->getOrganizationId(),
            $buyer->getId(),
            $preset->getId(),
            $geo,
            $volume,
            $stock,
            $stock ? null : $this->day($serviceOn),
            0,
            OfferStatus::Pending->value,
            $this->clock->now(),
            $this->clock->now(),
        );
        $this->entityManager->persist($offer);
        $this->entityManager->run();

        return $offer;
    }

    public function approve(User $admin, string $id, string $note = '', ?int $volume = null): Offer
    {
        return $this->decide($admin, $id, OfferStatus::Approved, $note, $volume);
    }

    public function reject(User $admin, string $id, string $note = ''): Offer
    {
        return $this->decide($admin, $id, OfferStatus::Rejected, $note === '' ? self::DEFAULT_REJECTION : $note, null);
    }

    public function decide(User $admin, string $id, OfferStatus $status, string $note, ?int $volume): Offer
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
        $offer = $this->ofOrganization($admin, $id);
        $note = trim($note);
        if ($status === OfferStatus::Rejected && mb_strlen($note) < 5) {
            throw new InvalidArgumentException('Tell the affiliate why the cap is rejected, at least 5 characters');
        }
        if ($offer->getStatus() === $status || ($status === OfferStatus::Approved && $offer->getStatus() === OfferStatus::Finished)) {
            return $offer;
        }
        if (!$offer->isPending()) {
            throw new DomainException('This cap was already ' . $this->word($offer) . ', undo the decision first');
        }

        $buyer = $this->buyer($offer);
        $company = $this->companies->findByAccount($offer->getBuyerId());
        $asked = $offer->getVolume();
        $now = $this->clock->now();
        $changes = [];
        if ($status === OfferStatus::Approved) {
            $offer->approve($now, $admin->getEmail(), $note, $volume);
            if ($offer->getVolume() !== $asked) {
                $changes[] = ['field' => 'Cap per day', 'from' => (string) $asked, 'to' => (string) $offer->getVolume()];
            }
            if ($company instanceof Company && in_array($company->getStage(), self::BEFORE_TRAFFIC, true)) {
                $from = $company->getStage();
                $this->stages->move($company, self::FIRST_TRAFFIC, $admin->getEmail(), 'Cap ' . $offer->getId() . ' approved');
                $changes[] = ['field' => 'Stage', 'from' => $from, 'to' => self::FIRST_TRAFFIC];
            }
        } else {
            $offer->reject($now, $admin->getEmail(), $note);
        }
        $label = $this->label($offer);
        $this->entityManager->persist($offer);
        $this->journal->record(
            $admin,
            EventCategory::Marketplace,
            ($status === OfferStatus::Approved ? 'Approved cap ' : 'Rejected cap ') . $label . ($note === '' ? '' : ': ' . $note),
            new EventTarget('account', $offer->getBuyerId(), $company?->getName() ?? $buyer->getEmail()),
            $changes,
        );
        $this->notifier->tell(
            $buyer,
            $status === OfferStatus::Approved ? NoticeKind::CapApproved : NoticeKind::CapRejected,
            $status === OfferStatus::Approved ? 'Your cap was approved' : 'Your cap was rejected',
            $label . ($note === '' ? '' : '. ' . $note),
            '/demands',
        );
        $this->entityManager->run();

        return $offer;
    }

    public function undo(User $admin, string $id): Offer
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
        $offer = $this->ofOrganization($admin, $id);
        if ($offer->isPending()) {
            return $offer;
        }
        $wasApproved = $offer->getStatus() !== OfferStatus::Rejected;
        $offer->undo($this->clock->now());
        $this->entityManager->persist($offer);
        $company = $this->companies->findByAccount($offer->getBuyerId());
        $changes = [];
        if ($wasApproved && $company instanceof Company) {
            $changes = $this->stageBack($company, $offer, $admin);
        }
        $this->journal->record(
            $admin,
            EventCategory::Marketplace,
            'Returned cap ' . $this->label($offer) . ' to the queue',
            new EventTarget('account', $offer->getBuyerId(), $company?->getName() ?? ''),
            $changes,
        );
        $this->entityManager->run();

        return $offer;
    }

    /**
     * @return list<array{field: string, from: string, to: string}>
     */
    private function stageBack(Company $company, Offer $offer, User $admin): array
    {
        $moves = array_values($this->moves->findByCompanies([$company->getId()])->toArray());
        $marker = 'Cap ' . $offer->getId() . ' approved';
        $at = null;
        foreach ($moves as $index => $move) {
            if ($move->getNote() === $marker) {
                $at = $index;
            }
        }
        if ($company->getStage() !== self::FIRST_TRAFFIC || $at === null || $at === 0) {
            return [];
        }
        $before = $moves[$at - 1]->getStage();
        $this->stages->move($company, $before, $admin->getEmail(), 'Cap approval undone');

        return [['field' => 'Stage', 'from' => self::FIRST_TRAFFIC, 'to' => $before]];
    }

    private function ofOrganization(User $admin, string $id): Offer
    {
        $offer = $this->offers->findById($id);
        if (!$offer instanceof Offer || $offer->getOrganizationId() !== $admin->getOrganizationId()) {
            throw new OfferMissingException('Offer was not found');
        }

        return $offer;
    }

    private function buyer(Offer $offer): User
    {
        $buyer = $this->users->findByPK($offer->getBuyerId());
        if (!$buyer instanceof User) {
            throw new OfferMissingException('The affiliate of this cap was not found');
        }

        return $buyer;
    }

    private function label(Offer $offer): string
    {
        $preset = $this->presets->findById($offer->getPresetId());

        return trim(sprintf(
            '%s %s %s, %d a day',
            $offer->getGeo(),
            $preset instanceof Preset ? ucfirst($preset->getVertical()) : '',
            strtoupper($preset instanceof Preset ? $preset->getPaymentModel() : ''),
            $offer->getVolume(),
        ));
    }

    private function word(Offer $offer): string
    {
        return $offer->getStatus() === OfferStatus::Rejected ? 'rejected' : 'approved';
    }

    private function day(?DateTimeImmutable $serviceOn): DateTimeImmutable
    {
        if (!$serviceOn instanceof DateTimeImmutable) {
            throw new InvalidArgumentException('Date must look like 2026-11-16');
        }
        $day = $serviceOn->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
        $now = $this->clock->now()->setTimezone(new DateTimeZone('UTC'));
        if ($day !== $now->format('Y-m-d') && $day !== $now->modify('+1 day')->format('Y-m-d')) {
            throw new InvalidArgumentException('Offer date must be today or tomorrow');
        }

        return $serviceOn;
    }
}
