<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\WalletDecideForm;
use App\Api\Form\WalletSuspiciousForm;
use App\Context\User\User;
use App\Context\Wallet\PayoutWalletDesk;
use Psr\Http\Message\ResponseInterface;

final readonly class WalletReviewController
{
    public function __construct(
        private ControlReply $reply,
        private PayoutWalletDesk $wallets,
    ) {}

    public function decide(WalletDecideForm $form): ResponseInterface
    {
        return $this->reply->companies(fn (User $admin): mixed => $this->wallets->decide($admin, $this->reply->id(), $form->walletState(), $form->note));
    }

    public function suspicious(WalletSuspiciousForm $form): ResponseInterface
    {
        return $this->reply->companies(fn (User $admin): mixed => $this->wallets->flag($admin, $this->reply->id(), $form->on));
    }
}
