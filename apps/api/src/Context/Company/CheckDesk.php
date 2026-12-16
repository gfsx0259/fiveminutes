<?php

declare(strict_types=1);

namespace App\Context\Company;

use App\Clock;
use App\Context\Admin\AdminGate;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\AdminRole;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\User\User;
use Cycle\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

final readonly class CheckDesk
{
    public function __construct(
        private AdminGate $gate,
        private CompanyLookup $lookup,
        private CompanyCheckRepository $checks,
        private AdminJournal $journal,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
    ) {}

    public function mark(User $admin, string $key, string $note): void
    {
        $this->access($admin);
        [$first, $second] = $this->parts($key);
        if ($this->checks->findByKey($admin->getOrganizationId(), $this->join($first, $second)) !== null) {
            return;
        }
        $note = mb_substr(trim($note), 0, 500);
        $this->entityManager->persist(new CompanyCheck($this->uuids->uuid4()->toString(), $admin->getOrganizationId(), $this->join($first, $second), $note, $admin->getEmail(), $this->clock->now()));
        $this->journal->record(
            $admin,
            EventCategory::Security,
            sprintf('Checked the match between %s and %s%s', $this->name($admin, $first), $this->name($admin, $second), $note === '' ? '' : ': ' . $note),
            $this->target($admin, $first),
        );
        $this->entityManager->run();
    }

    public function clear(User $admin, string $key): void
    {
        $this->access($admin);
        [$first, $second] = $this->parts($key);
        $check = $this->checks->findByKey($admin->getOrganizationId(), $this->join($first, $second));
        if ($check === null) {
            return;
        }
        $this->entityManager->delete($check);
        $this->journal->record(
            $admin,
            EventCategory::Security,
            sprintf('Took back the check of the match between %s and %s', $this->name($admin, $first), $this->name($admin, $second)),
            $this->target($admin, $first),
        );
        $this->entityManager->run();
    }

    private function access(User $admin): void
    {
        $this->gate->require($admin, AdminRole::Accounts, AdminRole::Fraud);
    }

    /**
     * @return array{string, string}
     */
    private function parts(string $key): array
    {
        $parts = explode(':', strtolower(trim($key)));
        if (count($parts) !== 2 || $parts[0] === $parts[1] || array_filter($parts, static fn (string $part): bool => preg_match('/^[0-9a-f-]{36}$/', $part) !== 1) !== []) {
            throw new InvalidArgumentException('The key must be two company ids joined with a colon');
        }
        sort($parts);

        return [$parts[0], $parts[1]];
    }

    private function join(string $first, string $second): string
    {
        return $first . ':' . $second;
    }

    private function name(User $admin, string $id): string
    {
        try {
            return $this->lookup->company($admin, $id)->getName();
        } catch (CompanyMissingException) {
            return 'a company';
        }
    }

    private function target(User $admin, string $id): ?EventTarget
    {
        try {
            $company = $this->lookup->company($admin, $id);
        } catch (CompanyMissingException) {
            return null;
        }

        return new EventTarget('account', $this->lookup->frontId($company), $company->getName());
    }
}
