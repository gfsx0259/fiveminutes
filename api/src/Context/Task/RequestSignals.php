<?php

declare(strict_types=1);

namespace App\Context\Task;

use App\Clock;
use App\Context\Company\Millis;
use App\Context\Market\OfferRepository;
use App\Context\Market\PresetRepository;
use App\Context\Queue\FailedMessageRepository;
use App\Context\Wallet\FundsKind;
use App\Context\Wallet\FundsRequestRepository;
use App\Context\Wallet\PayoutWalletRepository;
use App\Context\Wallet\PayoutWalletState;
use App\Context\Wallet\WalletDirection;
use DateTimeInterface;

final readonly class RequestSignals
{
    private const int LATE = 86_400_000;

    public function __construct(
        private FundsRequestRepository $funds,
        private OfferRepository $offers,
        private PresetRepository $presets,
        private PayoutWalletRepository $wallets,
        private FailedMessageRepository $failed,
        private SignalWords $words,
        private Millis $millis,
        private Clock $clock,
    ) {}

    /**
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    public function of(string $organizationId, array $cards): array
    {
        return [
            ...$this->funds($organizationId, $cards),
            ...$this->caps($organizationId, $cards),
            ...$this->newWallets($organizationId, $cards),
            ...$this->failures($organizationId),
        ];
    }

    /**
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    private function funds(string $organizationId, array $cards): array
    {
        $signals = [];
        foreach ($this->funds->pendingOfOrganization($organizationId) as $request) {
            $signals[] = new Signal(
                TaskKind::FundsRequest,
                $request->getId(),
                $this->isLate($request->getCreatedAt()),
                $request->getKind() === FundsKind::Deposit ? 'Check the top-up' : 'Pay the withdrawal',
                $this->words->dollars($request->getAmountCents()),
                '/balances',
                $cards[$request->getAccountId()] ?? null,
            );
        }

        return $signals;
    }

    /**
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    private function caps(string $organizationId, array $cards): array
    {
        $presets = [];
        foreach ($this->presets->findByOrganization($organizationId) as $preset) {
            $presets[$preset->getId()] = $preset;
        }
        $signals = [];
        foreach ($this->offers->findPendingByOrganization($organizationId) as $offer) {
            $preset = $presets[$offer->getPresetId()] ?? null;
            $signals[] = new Signal(
                TaskKind::CapRequest,
                $offer->getId(),
                $this->isLate($offer->getCreatedAt()),
                'Decide on the cap',
                trim(sprintf('%s %s %s, %d a day', $offer->getGeo(), ucfirst($preset?->getVertical() ?? ''), strtoupper($preset?->getPaymentModel() ?? ''), $offer->getVolume())),
                '/approvals?tab=caps',
                $cards[$offer->getBuyerId()] ?? null,
            );
        }

        return $signals;
    }

    /**
     * @param array<string, SignalCompany> $cards
     * @return list<Signal>
     */
    private function newWallets(string $organizationId, array $cards): array
    {
        $signals = [];
        foreach ($this->wallets->findByOrganization($organizationId) as $wallet) {
            if ($wallet->getDirection() === WalletDirection::Out && $wallet->getState() === PayoutWalletState::Pending) {
                $signals[] = new Signal(
                    TaskKind::WalletRequest,
                    $wallet->getId(),
                    $this->isLate($wallet->getCreatedAt()),
                    'Check the new payout wallet',
                    $this->words->masked($wallet->getAddress()),
                    '/approvals?tab=wallets',
                    $cards[$wallet->getAccountId()] ?? null,
                );
            }
        }

        return $signals;
    }

    /**
     * @return list<Signal>
     */
    private function failures(string $organizationId): array
    {
        $count = 0;
        foreach ($this->failed->waiting() as $message) {
            if (in_array($message->getOrganizationId(), [null, $organizationId], true)) {
                ++$count;
            }
        }

        return $count === 0 ? [] : [new Signal(
            TaskKind::FailedMessages,
            'all',
            true,
            'Messages were set aside',
            sprintf('%d %s failed three times, find out why and send again', $count, $count === 1 ? 'message' : 'messages'),
            '/balances?view=failed',
        )];
    }

    private function isLate(DateTimeInterface $at): bool
    {
        return $this->millis->of($this->clock->now()) - $this->millis->of($at) > self::LATE;
    }
}
