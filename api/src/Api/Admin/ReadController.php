<?php

declare(strict_types=1);

namespace App\Api\Admin;

use App\Api\Form\Admin\ReadDaysForm;
use App\Api\Form\Admin\ReadExportForm;
use App\Api\Form\Admin\ReadReportForm;
use App\Api\Form\Admin\ReadWindowForm;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Identity\CurrentUser;
use App\Context\Identity\NoAccountException;
use App\Context\Identity\NoSessionException;
use App\Context\Report\ActivityBook;
use App\Context\Report\DayBook;
use App\Context\Report\LedgerBook;
use App\Context\Report\ReportBook;
use App\Context\Report\ReportWindows;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;
use Yiisoft\RequestProvider\RequestProviderInterface;

final readonly class ReadController
{
    public function __construct(
        private CurrentUser $currentUser,
        private AdminGate $gate,
        private ReportWindows $windows,
        private DayBook $days,
        private LedgerBook $ledger,
        private ActivityBook $activity,
        private ReportBook $report,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private DataResponseFactoryInterface $responses,
        private RequestProviderInterface $requests,
    ) {}

    public function days(ReadDaysForm $form): ResponseInterface
    {
        return $this->answer(fn (User $admin): array => [
            'days' => $this->days->days($admin->getOrganizationId(), $this->windows->ofDays($form->days, $form->tz)),
        ]);
    }

    public function ledger(ReadWindowForm $form): ResponseInterface
    {
        return $this->answer(function (User $admin) use ($form): array {
            $account = trim($form->account);
            if ($account !== '' && preg_match('/^[0-9a-fA-F-]{36}$/', $account) !== 1) {
                return ['entries' => [], 'truncated' => false];
            }

            return $this->ledger->entries(
                $admin->getOrganizationId(),
                $this->windows->ofDays($form->days, $form->tz),
                $account === '' ? null : strtolower($account),
            );
        });
    }

    public function activity(ReadWindowForm $form): ResponseInterface
    {
        return $this->answer(fn (User $admin): array => [
            'events' => $this->activity->events($admin->getOrganizationId(), $this->windows->ofDays($form->days, $form->tz)),
        ]);
    }

    public function report(ReadReportForm $form): ResponseInterface
    {
        return $this->answer(fn (User $admin): array => [
            'rows' => $this->report->rows(
                $admin->getOrganizationId(),
                $this->windows->between($form->from, $form->to, $form->tz),
                $form->group,
                $form->role,
            ),
        ]);
    }

    public function export(ReadExportForm $form): ResponseInterface
    {
        return $this->answer(function (User $admin) use ($form): array {
            $noun = match ($form->what) {
                'transactions' => $form->rows === 1 ? 'transaction' : 'transactions',
                'activity' => $form->rows === 1 ? 'activity entry' : 'activity entries',
                default => $form->rows === 1 ? 'delivery' : 'deliveries',
            };
            $this->journal->record(
                $admin,
                EventCategory::Security,
                sprintf('Exported %d %s to CSV', $form->rows, $noun),
                ip: $this->address(),
            );
            $this->entityManager->run();

            return ['ok' => true];
        });
    }

    /**
     * @param callable(User): array<string, mixed> $action
     */
    private function answer(callable $action): ResponseInterface
    {
        try {
            $admin = $this->currentUser->requireActor($this->requests->get()->getHeaderLine('Cookie'));
            $this->gate->require($admin);

            return $this->responses->createResponse($action($admin));
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    private function address(): ?string
    {
        $request = $this->requests->get();
        $forwarded = trim(explode(',', $request->getHeaderLine('X-Forwarded-For'))[0]);
        $address = $forwarded !== '' ? $forwarded : (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        return $address === '' ? null : $address;
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        if ($exception instanceof NoSessionException) {
            return $this->responses->createResponse(['error' => 'No session'], 401);
        }
        if ($exception instanceof InvalidArgumentException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 400);
        }
        if ($exception instanceof NoAccountException || $exception instanceof DomainException) {
            return $this->responses->createResponse(['error' => $exception->getMessage()], 403);
        }

        throw $exception;
    }
}
