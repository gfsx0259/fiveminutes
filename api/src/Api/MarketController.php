<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\AdminStockRemoveForm;
use App\Api\Form\AdminStockSaleForm;
use App\Api\Form\OfferForm;
use App\Api\Form\OrderForm;
use App\Api\Form\PresetForm;
use App\Api\Form\StockQuoteForm;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Market\AdminStockBoard;
use App\Context\Market\Cabinet;
use App\Context\Market\OfferDesk;
use App\Context\Market\OfferMissingException;
use App\Context\Market\Order;
use App\Context\Market\OrderDesk;
use App\Context\Market\OrderMissingException;
use App\Context\Market\PresetDesk;
use App\Context\Market\PresetMissingException;
use App\Context\Market\Warehouse;
use App\Context\Team\Permission;
use App\Context\Team\Seat;
use App\Context\Team\TeamBudget;
use App\Context\Team\TeamDemands;
use App\Context\Team\TeamOrders;
use App\Context\Team\TeamUnitMissingException;
use App\Context\User\User;
use App\Context\User\UserRepository;
use App\Context\User\UserRole;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;
use Yiisoft\Router\CurrentRoute;

final readonly class MarketController
{
    public function __construct(
        private CurrentUser $currentUser,
        private PresetDesk $presets,
        private OrderDesk $orders,
        private OfferDesk $offers,
        private Cabinet $cabinet,
        private Warehouse $warehouse,
        private AdminStockBoard $adminStockBoard,
        private TeamOrders $teamOrders,
        private TeamDemands $teamDemands,
        private TeamBudget $teamBudget,
        private UserRepository $users,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
        private CurrentRoute $route,
    ) {}

    public function presets(): ResponseInterface
    {
        return $this->list(fn (User $user): array => ['presets' => $this->cabinet->presets($user)]);
    }

    public function openPreset(PresetForm $form): ResponseInterface
    {
        try {
            $preset = $this->presets->open(
                $this->user(),
                $form->country(),
                $form->trafficSource(),
                $form->age(),
                $form->gender(),
                $form->vertical(),
                $form->paymentModel(),
                $form->cr(),
                $form->basePriceCents(),
            );
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['id' => $preset->getId()]);
    }

    public function openPresetFromReview(PresetForm $form): ResponseInterface
    {
        try {
            $result = $this->presets->openFromReview(
                $this->user(),
                $form->country(),
                $form->trafficSource(),
                $form->age(),
                $form->gender(),
                $form->vertical(),
                $form->paymentModel(),
                $form->cr(),
                $form->basePriceCents(),
            );
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse([
            'id' => $result['preset']->getId(),
            'stamped' => $result['stamped'],
        ]);
    }

    public function deletePreset(): ResponseInterface
    {
        try {
            $this->presets->remove($this->user(), $this->id());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['ok' => true]);
    }

    public function orders(): ResponseInterface
    {
        try {
            $seat = $this->seat();

            return $this->responses->createResponse([
                'orders' => $this->teamOrders->present($seat, $this->cabinet->orders($seat->getAccount())),
            ]);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function openOrder(OrderForm $form): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::OrdersManage);
            [$partner, $teamId, $place] = $this->orderOwner($seat, $form);
            $order = $this->teamBudget->guard($partner, function () use ($partner, $teamId, $form, $place): Order {
                $this->teamBudget->assertFits($partner, $teamId, fn (): int => $form->stock()
                    ? (int) $this->warehouse->quote(
                        $partner,
                        $form->presetId(),
                        $form->volume(),
                        $form->stockLeadGender(),
                        $form->stockPickPreference(),
                    )['totalCents']
                    : $form->priceCents() * $form->volume());
                $order = $this->orders->open(
                    $partner,
                    $form->presetId(),
                    $form->geo(),
                    $form->volume(),
                    $form->priceCents(),
                    $form->paymentModel(),
                    $form->stock(),
                    $form->serviceOn(),
                    $form->opensAt(),
                    $form->closesAt(),
                    $form->stockLeadGender(),
                    $form->stockPickPreference(),
                    $form->timezone(),
                    $form->meta(),
                );
                $place($order);

                return $order;
            });
            $this->teamBudget->alert($partner);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse([
            'id' => $order->getId(),
            'status' => $order->getStatus()->value,
            'supplied' => $order->getSuppliedCount(),
        ]);
    }

    /**
     * @return array{0: User, 1: ?string, 2: callable(Order): void}
     */
    private function orderOwner(Seat $seat, OrderForm $form): array
    {
        $actor = $seat->getAccount();
        if ($actor->getRole() === UserRole::Admin) {
            $partnerId = $form->partnerId();
            if ($partnerId === null) {
                throw new InvalidArgumentException('Choose a partner for this order');
            }
            $partner = $this->users->findByPK($partnerId);
            if (
                !$partner instanceof User
                || $partner->getRole() !== UserRole::Partner
                || $partner->getOrganizationId() !== $actor->getOrganizationId()
            ) {
                throw new InvalidArgumentException('Partner was not found');
            }

            return [
                $partner,
                null,
                fn (Order $order): mixed => $this->teamOrders->placeForAccount(
                    $partner,
                    $actor->getEmail(),
                    $order,
                    null,
                ),
            ];
        }

        if ($form->partnerId() !== null && $form->partnerId() !== $actor->getId()) {
            throw new DomainException('Only an admin can open an order for another partner');
        }

        $teamId = $this->teamOrders->unitForNewOrder($seat, $form->teamId());

        return [
            $actor,
            $teamId,
            fn (Order $order): mixed => $this->teamOrders->place($seat, $order, $teamId),
        ];
    }

    public function warehouse(): ResponseInterface
    {
        return $this->list(function (User $user): array {
            $bundle = $this->warehouse->inventory($user);

            return [
                'shelfAgePolicy' => $bundle['shelfAgePolicy'],
                'stock' => $bundle['stock'],
            ];
        });
    }

    public function stockQuote(StockQuoteForm $form): ResponseInterface
    {
        try {
            $quote = $this->warehouse->quote(
                $this->user(),
                $form->presetId(),
                $form->quantity(),
                $form->stockLeadGender(),
                $form->stockPickPreference(),
            );
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($quote);
    }

    public function pauseOrder(): ResponseInterface
    {
        return $this->changeOrder(fn (User $user, string $id) => $this->orders->pause($user, $id));
    }

    public function resumeOrder(): ResponseInterface
    {
        return $this->changeOrder(fn (User $user, string $id) => $this->orders->resume($user, $id));
    }

    public function finishOrder(): ResponseInterface
    {
        return $this->changeOrder(fn (User $user, string $id) => $this->orders->finish($user, $id));
    }

    public function caps(): ResponseInterface
    {
        return $this->list(fn (User $user): array => ['caps' => $this->cabinet->caps($user)], Permission::DemandsView);
    }

    public function offers(): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::DemandsView);

            return $this->responses->createResponse([
                'offers' => $this->teamDemands->present($seat, $this->cabinet->offers($seat->getAccount())),
            ]);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function approvalCaps(): ResponseInterface
    {
        return $this->list(fn (User $user): array => $this->cabinet->approvalCaps($user));
    }

    public function adminStock(): ResponseInterface
    {
        return $this->list(fn (User $user): array => $this->adminStockBoard->overview($user));
    }

    public function adminStockSale(AdminStockSaleForm $form): ResponseInterface
    {
        try {
            $changed = $this->adminStockBoard->setSale($this->user(), $form->lotIds(), $form->onSale());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['changed' => $changed]);
    }

    public function adminStockRemoveOld(AdminStockRemoveForm $form): ResponseInterface
    {
        try {
            $result = $this->adminStockBoard->removeOld(
                $this->user(),
                $form->lotIds(),
                $form->olderThanHours(),
            );
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse($result);
    }

    public function openOffer(OfferForm $form): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::DemandsManage);
            $teamId = $this->teamDemands->unitForNewDemand($seat, $form->teamId());
            $offer = $this->offers->open(
                $seat->getAccount(),
                $form->presetId(),
                $form->geo(),
                $form->volume(),
                $form->stock(),
                $form->serviceOn(),
            );
            $this->teamDemands->place($seat, $offer, $teamId);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['id' => $offer->getId(), 'status' => $offer->getStatus()->value]);
    }

    public function approveOffer(): ResponseInterface
    {
        return $this->changeOffer(fn (User $user, string $id) => $this->offers->approve($user, $id));
    }

    public function rejectOffer(): ResponseInterface
    {
        return $this->changeOffer(fn (User $user, string $id) => $this->offers->reject($user, $id));
    }

    /**
     * @param callable(User): array<string, mixed> $body
     */
    private function list(callable $body, ?Permission $permission = null): ResponseInterface
    {
        try {
            return $this->responses->createResponse($body($this->user($permission)));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    /**
     * @param callable(User, string): \App\Context\Market\Order $change
     */
    private function changeOrder(callable $change): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::OrdersManage);
            if (!$this->teamOrders->sees($seat, $this->id())) {
                throw new OrderMissingException('Order not found');
            }
            $order = $change($seat->getAccount(), $this->id());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['id' => $order->getId(), 'status' => $order->getStatus()->value]);
    }

    /**
     * @param callable(User, string): \App\Context\Market\Offer $change
     */
    private function changeOffer(callable $change): ResponseInterface
    {
        try {
            $offer = $change($this->user(), $this->id());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['id' => $offer->getId(), 'status' => $offer->getStatus()->value]);
    }

    private function user(?Permission $permission = null): User
    {
        return $this->currentUser->require($this->requests->get()->getHeaderLine('Cookie'), $permission);
    }

    private function seat(): Seat
    {
        return $this->currentUser->seat($this->requests->get()->getHeaderLine('Cookie'));
    }

    private function id(): string
    {
        return (string) $this->route->getArgument('id');
    }

    private function conflict(string $message): bool
    {
        foreach (['not in progress', 'not paused', 'not pending', 'already finished', 'no room', 'cannot be removed'] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if (
            $exception instanceof PresetMissingException
            || $exception instanceof OrderMissingException
            || $exception instanceof OfferMissingException
            || $exception instanceof TeamUnitMissingException
        ) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 404);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof DomainException && $this->conflict($exception->getMessage())) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 409);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
