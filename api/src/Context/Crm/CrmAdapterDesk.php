<?php

declare(strict_types=1);

namespace App\Context\Crm;

use App\Clock;
use App\Context\Admin\AdminJournal;
use App\Context\Admin\EventCategory;
use App\Context\Admin\EventTarget;
use App\Context\Postback\PostbackRequest;
use App\Context\Postback\PostbackSender;
use App\Context\User\User;
use App\Context\User\UserRole;
use Cycle\ORM\EntityManagerInterface;
use Doctrine\Common\Collections\Collection;
use DomainException;
use InvalidArgumentException;
use Ramsey\Uuid\UuidFactoryInterface;

/**
 * Adapters are kept by the admin of the organization; partners only pick one when they connect a CRM.
 */
final readonly class CrmAdapterDesk
{
    private const int VALUE_LIMIT = 2000;

    public function __construct(
        private CrmAdapterRepository $adapters,
        private CrmConnectionRepository $connections,
        private CrmAdapterSchema $schema,
        private CrmRequestBuilder $requests,
        private CrmAnswerReader $answers,
        private PostbackSender $sender,
        private CrmMasker $masker,
        private EntityManagerInterface $entityManager,
        private UuidFactoryInterface $uuids,
        private Clock $clock,
        private AdminJournal $journal,
    ) {}

    /**
     * @return Collection<int, CrmAdapter>
     */
    public function list(User $admin): Collection
    {
        $this->requireAdmin($admin);

        return $this->adapters->findForOrganization($admin->getOrganizationId());
    }

    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     */
    public function create(User $admin, string $slug, string $name, array $fields, array $push, ?array $pull, bool $active): CrmAdapter
    {
        $this->requireAdmin($admin);
        $clean = $this->schema->check($fields, $push, $pull);
        $slug = $this->slug($slug);
        $name = $this->name($name);
        $this->requireFreeSlug($admin, $slug, null);
        $now = $this->clock->now();
        $adapter = new CrmAdapter(
            $this->uuids->uuid4()->toString(),
            $admin->getOrganizationId(),
            $slug,
            $name,
            $clean['fields'],
            $clean['push'],
            $clean['pull'],
            $active,
            $now,
            $now,
        );
        $this->journal->record($admin, EventCategory::Integrations, 'Created the ' . $adapter->getName() . ' adapter', $this->target($adapter));
        $this->entityManager->persist($adapter);
        $this->entityManager->run();

        return $adapter;
    }

    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     */
    public function update(User $admin, string $id, string $slug, string $name, array $fields, array $push, ?array $pull, bool $active): CrmAdapter
    {
        $adapter = $this->owned($admin, $id);
        $clean = $this->schema->check($fields, $push, $pull);
        $slug = $this->slug($slug);
        $this->requireFreeSlug($admin, $slug, $adapter->getId());
        $changes = [];
        $beforeName = $adapter->getName();
        $beforeSlug = $adapter->getSlug();
        $beforeActive = $adapter->isActive();
        $beforeSchema = [$adapter->getFields(), $adapter->getPushSchema(), $adapter->getPullSchema()];
        $adapter->revise($slug, $this->name($name), $clean['fields'], $clean['push'], $clean['pull'], $active, $this->clock->now());
        if ($beforeName !== $adapter->getName()) {
            $changes[] = ['field' => 'Name', 'from' => $beforeName, 'to' => $adapter->getName()];
        }
        if ($beforeSlug !== $adapter->getSlug()) {
            $changes[] = ['field' => 'Slug', 'from' => $beforeSlug, 'to' => $adapter->getSlug()];
        }
        if ($beforeActive !== $adapter->isActive()) {
            $changes[] = ['field' => 'Active', 'from' => $beforeActive ? 'Yes' : 'No', 'to' => $adapter->isActive() ? 'Yes' : 'No'];
        }
        if ($beforeSchema !== [$adapter->getFields(), $adapter->getPushSchema(), $adapter->getPullSchema()]) {
            $changes[] = ['field' => 'Request settings', 'from' => 'Previous', 'to' => 'Updated'];
        }
        $this->journal->record($admin, EventCategory::Integrations, 'Updated the ' . $adapter->getName() . ' adapter', $this->target($adapter), $changes);
        $this->entityManager->persist($adapter);
        $this->entityManager->run();

        return $adapter;
    }

    public function delete(User $admin, string $id): void
    {
        $adapter = $this->owned($admin, $id);
        $used = count($this->connections->findForAdapter($adapter->getId()));
        if ($used > 0) {
            throw new DomainException(sprintf('Adapter is used by %d %s of partners. Switch it off instead', $used, $used === 1 ? 'connection' : 'connections'));
        }
        $this->journal->record($admin, EventCategory::Integrations, 'Deleted the ' . $adapter->getName() . ' adapter', $this->target($adapter));
        $this->entityManager->delete($adapter);
        $this->entityManager->run();
    }

    /**
     * Shows what the adapter would send for a sample lead, without sending anything.
     *
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     * @param array<string, string> $values What a partner would have typed into the fields
     * @return array<string, mixed>
     */
    public function preview(User $admin, array $fields, array $push, ?array $pull, array $values): array
    {
        $this->requireAdmin($admin);
        [$clean, $context, $secrets] = $this->prepared($fields, $push, $pull, $values);
        $result = ['push' => $this->masker->request($this->requests->build($clean['push'], $context), $secrets)];
        if ($clean['pull'] !== null) {
            $pull = $clean['pull'];
            $format = (string) $pull['date_format'];
            $now = $this->clock->now();
            $poll = [
                'from' => $now->modify('-' . $pull['window_days'] . ' days')->format($format),
                'to' => $now->format($format),
                'page' => '1',
            ];
            $result['pull'] = $this->masker->request($this->requests->build($pull, $context->withPoll($poll)), $secrets);
        }

        return $result;
    }

    /**
     * Sends the sample push with the typed field values (as a partner would) and reads the CRM answer.
     *
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     * @param array<string, string> $values
     * @return array{request: PostbackRequest, status: ?int, body: string, error: string, durationMs: int, answer: ?CrmAnswer}
     */
    public function test(User $admin, array $fields, array $push, ?array $pull, array $values): array
    {
        $this->requireAdmin($admin);
        [$clean, $context, $secrets] = $this->prepared($fields, $push, $pull, $values);
        $request = $this->requests->build($clean['push'], $context);
        $probe = $this->sender->probe($request);
        /** @var array<string, mixed> $response */
        $response = $clean['push']['response'] ?? [];
        $answer = $probe->code === null ? null : $this->answers->read($response, $probe->code, $probe->body);

        return [
            'request' => $this->masker->request($request, $secrets),
            'status' => $probe->code,
            'body' => $this->masker->text(mb_substr($probe->body, 0, self::VALUE_LIMIT), $secrets),
            'error' => $this->masker->text($probe->error, $secrets),
            'durationMs' => $probe->durationMs,
            'answer' => $answer,
        ];
    }

    /**
     * @param array<mixed, mixed> $fields
     * @param array<mixed, mixed> $push
     * @param array<mixed, mixed>|null $pull
     * @param array<string, string> $values
     * @return array{0: array{fields: list<array<string, mixed>>, push: array<string, mixed>, pull: ?array<string, mixed>}, 1: CrmContext, 2: list<string>}
     */
    private function prepared(array $fields, array $push, ?array $pull, array $values): array
    {
        $clean = $this->schema->check($fields, $push, $pull);
        $samples = [];
        $secrets = [];
        foreach ($clean['fields'] as $field) {
            $typed = is_string($values[$field['key']] ?? null) ? trim($values[$field['key']]) : '';
            $samples[$field['key']] = $typed !== '' ? $typed : ($field['default'] === null ? '<' . $field['key'] . '>' : '');
            if ($field['secret'] && $typed !== '') {
                $secrets[] = $typed;
            }
        }

        return [$clean, CrmContext::of($clean['fields'], CrmLeadValues::sample(), $samples), $secrets];
    }

    private function target(CrmAdapter $adapter): EventTarget
    {
        return new EventTarget('setting', $adapter->getId(), $adapter->getName());
    }

    private function owned(User $admin, string $id): CrmAdapter
    {
        $this->requireAdmin($admin);
        $adapter = $this->adapters->findById($id);
        if ($adapter === null || $adapter->getOrganizationId() !== $admin->getOrganizationId()) {
            throw new CrmAdapterMissingException('Adapter was not found');
        }

        return $adapter;
    }

    private function requireAdmin(User $user): void
    {
        if ($user->getRole() !== UserRole::Admin) {
            throw new DomainException('Only an admin keeps adapters');
        }
    }

    private function slug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        if (preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $slug) !== 1) {
            throw new InvalidArgumentException('Slug must be lowercase letters, digits and dashes');
        }

        return $slug;
    }

    private function name(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 80) {
            throw new InvalidArgumentException('Name must be from 1 to 80 characters');
        }

        return $name;
    }

    private function requireFreeSlug(User $admin, string $slug, ?string $except): void
    {
        $other = $this->adapters->findBySlug($admin->getOrganizationId(), $slug);
        if ($other !== null && $other->getId() !== $except) {
            throw new DomainException('Slug is already used by another adapter');
        }
    }
}
