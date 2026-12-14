<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\CapDecideForm;
use App\Context\Market\OfferDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;

final readonly class CapReviewController
{
    public function __construct(
        private ControlReply $reply,
        private OfferDesk $offers,
    ) {}

    public function decide(CapDecideForm $form): ResponseInterface
    {
        return $this->reply->companies(fn (User $admin): mixed => $this->offers->decide($admin, $this->reply->id(), $form->offerStatus(), $form->note, $form->capPerDay));
    }

    public function undo(): ResponseInterface
    {
        return $this->reply->companies(fn (User $admin): mixed => $this->offers->undo($admin, $this->reply->id()));
    }
}
