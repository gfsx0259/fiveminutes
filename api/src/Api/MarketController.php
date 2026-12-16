<?php

declare(strict_types=1);

namespace App\Api;

use App\Api\Form\AdminStockRemoveForm;
use App\Api\Form\AdminStockSaleForm;
use App\Api\Form\OfferForm;
use App\Api\Form\OfferRejectForm;
use App\Api\Form\OrderEditForm;
use App\Api\Form\OrderForm;
use App\Api\Form\PresetForm;
use App\Api\Form\PresetUpdateForm;
use App\Api\Form\StockQuoteForm;
use App\Context\Company\CompanyMissingException;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Market\AdminStockBoard;
use App\Context\Market\Cabinet;
use App\Context\Market\OfferCanceller;
use App\Context\Market\OfferDesk;
use App\Context\Market\OfferMissingException;
use App\Context\Market\Order;
use App\Context\Market\OrderListQuery;
use App\Context\Market\OrganizationMarkup;
use App\Context\Market\OrderDesk;
use App\Context\Market\OrderEditor;
use App\Context\Market\OrderMissingException;
use App\Context\Market\OrderOwners;
use App\Context\Market\OrderStateException;
use App\Context\Market\Preset;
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
        private OrderEditor $orderEditor,
        private OrderOwners $orderOwners,
        private OfferCanceller $offerCanceller,
        private Cabinet $cabinet,
        private Warehouse $warehouse,
        private AdminStockBoard $adminStockBoard,
        private TeamOrders $teamOrders,
        private TeamDemands $teamDemands,
        private TeamBudget $teamBudget,
        private UserRepository $users,
        private OrganizationMarkup $markup,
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

    public function updatePreset(PresetUpdateForm $form): ResponseInterface
    {
        return $this->changePreset(fn (User $admin, string $id) => $this->presets->update($admin, $id, $form->basePriceCents, $form->cr));
    }

    public function archivePreset(): ResponseInterface
    {
        return $this->changePreset(fn (User $admin, string $id) => $this->presets->archive($admin, $id));
    }

    public function restorePreset(): ResponseInterface
    {
        return $this->changePreset(fn (User $admin, string $id) => $this->presets->restore($admin, $id));
    }

    public function orders(): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $query = OrderListQuery::fromParams($this->requests->get()->getQueryParams());
            if ($query === null) {
                return $this->responses->createResponse([
                    'orders' => $this->teamOrders->present($seat, $this->cabinet->orders($seat->getAccount())),
                ]);
            }
            $visible = $this->teamOrders->visibleOrderIds($seat);
            $page = $this->cabinet->orderPage(
                $seat->getAccount(),
                $query,
                $visible === null ? null : array_map('strval', array_keys($visible)),
            );

            return $this->responses->createResponse([
                'orders' => $this->teamOrders->present($seat, $page['rows']),
                'total' => $page['total'],
                'partners' => $page['partners'],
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
            $seat = $this->orderOwners->seatFor($seat, $form->partnerId());
            $partner = $seat->getAccount();
            $teamId = $this->teamOrders->unitForNewOrder($seat, $form->teamId());
            $order = $this->teamBudget->guard($partner, function () use ($seat, $partner, $teamId, $form): Order {
                $this->teamBudget->assertFits($partner, $teamId, fn (): int => $form->stock()
                    ? (int) $this->warehouse->quote(
                        $partner,
                        $form->presetId(),
                        $form->volume(),
                        $form->stockLeadGender(),
                        $form->stockPickPreference(),
                    )['totalCents']
                    : $this->markup->partnerPaysCents($partner->getOrganizationId(), $partner->getId(), $form->priceCents()) * $form->volume());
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
                $this->teamOrders->place($seat, $order, $teamId);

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

    public function editOrder(OrderEditForm $form): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::OrdersManage);
            if (!$this->teamOrders->sees($seat, $this->id())) {
                throw new OrderMissingException('Order not found');
            }
            $order = $this->orderEditor->edit($seat->getAccount(), $this->id(), $form->volume, $form->opensAt, $form->closesAt);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse([
            'id' => $order->getId(),
            'status' => $order->getStatus()->value,
            'volume' => $order->getVolume(),
            'opensAt' => $order->getOpensAt(),
            'closesAt' => $order->getClosesAt(),
        ]);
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

    public function cancelOffer(): ResponseInterface
    {
        try {
            $seat = $this->seat();
            $seat->authorize(Permission::DemandsManage);
            if (!$this->teamDemands->sees($seat, $this->id())) {
                throw new OfferMissingException('Offer not found');
            }
            $offer = $this->offerCanceller->cancel($seat->getAccount(), $this->id());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse(['id' => $offer->getId(), 'status' => $offer->getStatus()->value]);
    }

    public function approveOffer(): ResponseInterface
    {
        return $this->changeOffer(fn (User $user, string $id) => $this->offers->approve($user, $id));
    }

    public function rejectOffer(OfferRejectForm $form): ResponseInterface
    {
        return $this->changeOffer(fn (User $user, string $id) => $this->offers->reject($user, $id, $form->note));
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
     * @param callable(User, string): Preset $change
     */
    private function changePreset(callable $change): ResponseInterface
    {
        try {
            $preset = $change($this->user(), $this->id());
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->responses->createResponse([
            'id' => $preset->getId(),
            'basePriceCents' => $preset->getBasePriceCents(),
            'cr' => $preset->getCr(),
            'archived' => $preset->isArchived(),
        ]);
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
        foreach (['not in progress', 'not paused', 'not pending', 'already finished', 'already closed', 'no room', 'cannot be removed', 'is archived', 'cannot be edited'] as $needle) {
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
            || $exception instanceof CompanyMissingException
        ) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 404);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof OrderStateException || ($exception instanceof DomainException && $this->conflict($exception->getMessage()))) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 409);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
