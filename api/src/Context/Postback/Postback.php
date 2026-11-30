<?php

declare(strict_types=1);

namespace App\Context\Postback;

use Cycle\Annotated\Annotation\Column;
use Cycle\Annotated\Annotation\Entity;
use DateTimeInterface;
use InvalidArgumentException;
use ValueError;

#[Entity(repository: PostbackRepository::class, table: 'postbacks')]
class Postback
{
    public const array METHODS = ['GET', 'POST'];

    /**
     * @param array<string, string> $headers
     * @param list<array{field: string, operator: string, value: string}> $filters
     */
    public function __construct(
        #[Column(type: 'uuid', primary: true)]
        private readonly string $id,
        #[Column(type: 'uuid', name: 'organization_id')]
        private readonly string $organizationId,
        #[Column(type: 'uuid', name: 'account_id')]
        private readonly string $accountId,
        #[Column(type: 'string', name: 'owner_role')]
        private readonly string $ownerRole,
        #[Column(type: 'string')]
        private string $name,
        #[Column(type: 'string')]
        private string $event,
        #[Column(type: 'string')]
        private string $method,
        #[Column(type: 'text')]
        private string $url,
        #[Column(type: 'jsonb', typecast: 'json')]
        private array $headers,
        #[Column(type: 'text')]
        private string $body,
        #[Column(type: 'jsonb', typecast: 'json')]
        private array $filters,
        #[Column(type: 'boolean', typecast: 'bool')]
        private bool $active,
        #[Column(type: 'datetime', name: 'created_at', typecast: 'datetime')]
        private readonly DateTimeInterface $createdAt,
        #[Column(type: 'datetime', name: 'updated_at', typecast: 'datetime')]
        private DateTimeInterface $updatedAt,
    ) {
        $this->check();
    }

    /**
     * @param array<string, string> $headers
     * @param list<array{field: string, operator: string, value: string}> $filters
     */
    public function revise(
        string $name,
        string $event,
        string $method,
        string $url,
        array $headers,
        string $body,
        array $filters,
        bool $active,
        DateTimeInterface $at,
    ): void {
        $this->name = $name;
        $this->event = $event;
        $this->method = $method;
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body;
        $this->filters = $filters;
        $this->active = $active;
        $this->updatedAt = $at;
        $this->check();
    }

    public function switch(bool $active, DateTimeInterface $at): void
    {
        $this->active = $active;
        $this->updatedAt = $at;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrganizationId(): string
    {
        return $this->organizationId;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function getOwnerRole(): string
    {
        return $this->ownerRole;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEvent(): PostbackEvent
    {
        return PostbackEvent::from($this->event);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * @return list<array{field: string, operator: string, value: string}>
     */
    public function getFilters(): array
    {
        return $this->filters;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeInterface
    {
        return $this->updatedAt;
    }

    private function check(): void
    {
        $this->name = trim($this->name);
        if ($this->name === '' || mb_strlen($this->name) > 80) {
            throw new InvalidArgumentException('Name must be from 1 to 80 characters');
        }
        try {
            PostbackEvent::from($this->event);
        } catch (ValueError) {
            throw new InvalidArgumentException('Event is not supported');
        }
        $this->method = strtoupper(trim($this->method));
        if (!in_array($this->method, self::METHODS, true)) {
            throw new InvalidArgumentException('Method must be GET or POST');
        }
        $this->url = trim($this->url);
        $scheme = strtolower((string) parse_url(preg_replace('/\{\{?[^}]*\}?\}/', 'x', $this->url) ?? '', PHP_URL_SCHEME));
        $host = (string) parse_url(preg_replace('/\{\{?[^}]*\}?\}/', 'x', $this->url) ?? '', PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || strlen($this->url) > 2000) {
            throw new InvalidArgumentException('URL must be an http or https address');
        }
        if (count($this->headers) > 10) {
            throw new InvalidArgumentException('A postback holds at most 10 headers');
        }
        foreach ($this->headers as $header => $value) {
            if (preg_match('/^[A-Za-z0-9-]{1,64}$/', (string) $header) !== 1) {
                throw new InvalidArgumentException('Header name is invalid: ' . $header);
            }
            if (strlen($value) > 500 || preg_match('/[\r\n]/', $value) === 1) {
                throw new InvalidArgumentException('Header value is invalid: ' . $header);
            }
        }
        if (strlen($this->body) > 10000) {
            throw new InvalidArgumentException('Body must be 10 000 characters or fewer');
        }
    }
}
