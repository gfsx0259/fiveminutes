<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\CompanyCrmForm;
use App\Api\Form\DeliveryResendForm;
use App\Context\Crm\CrmPause;
use App\Context\Crm\DeliveryBook;
use App\Context\Crm\DeliveryDesk;
use App\Context\User\User;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class DeliveryController
{
    public function __construct(
        private ControlReply $reply,
        private DeliveryBook $book,
        private DeliveryDesk $desk,
        private CrmPause $pause,
        private RequestProviderInterface $requests,
    ) {}

    public function index(): ResponseInterface
    {
        $days = (int) ($this->requests->get()->getQueryParams()['days'] ?? 3);

        return $this->reply->json(fn (User $admin): array => ['deliveries' => $this->book->recent($admin, $days)]);
    }

    public function resend(DeliveryResendForm $form): ResponseInterface
    {
        return $this->reply->json(fn (User $admin): array => $this->desk->resend($admin, $form->ids));
    }

    public function pause(CompanyCrmForm $form): ResponseInterface
    {
        return $this->reply->companies(fn (User $admin): mixed => $this->pause->switch($admin, $this->reply->id(), $form->paused));
    }
}
