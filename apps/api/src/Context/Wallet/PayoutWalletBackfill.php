<?php

declare(strict_types=1);

namespace App\Context\Wallet;

use App\Context\Admin\AdminJournal;
use Cycle\ORM\EntityManagerInterface;

final readonly class PayoutWalletBackfill
{
    public function __construct(
        private FundsRequestRepository $requests,
        private PayoutWalletDesk $wallets,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array{linked: int, verified: int}
     */
    public function run(): array
    {
        $linked = 0;
        $verified = [];
        foreach ($this->requests->findWithoutWallet() as $request) {
            $wallet = $this->walletOf($request);
            if ($wallet === null) {
                continue;
            }
            $request->attach($wallet);
            $this->entityManager->persist($request);
            $linked++;
            if ($request->getKind() === FundsKind::Withdrawal && $request->getStatus() === FundsStatus::Completed) {
                $this->wallets->verify($wallet, AdminJournal::SYSTEM);
                $verified[$wallet->getId()] = true;
            }
            $this->entityManager->run();
        }

        return ['linked' => $linked, 'verified' => count($verified)];
    }

    private function walletOf(FundsRequest $request): ?PayoutWallet
    {
        $outgoing = $request->getKind() === FundsKind::Withdrawal;
        $address = $outgoing ? $request->getDestination() : $request->getSender();
        if ($address === null || trim($address) === '') {
            return null;
        }

        return $this->wallets->ensure(
            $request->getOrganizationId(),
            $request->getAccountId(),
            $outgoing ? WalletDirection::Out : WalletDirection::In,
            $request->getMethod(),
            $address,
        );
    }
}
