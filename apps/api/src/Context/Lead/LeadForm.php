<?php

declare(strict_types=1);

namespace App\Context\Lead;

use App\Context\Market\Vertical;
use App\Validator\DisposableEmail;
use App\Validator\Phone;
use App\Value\MetaMap;
use InvalidArgumentException;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Email;
use Yiisoft\Validator\Rule\Ip;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;

/**
 * A lead as a buyer sends it: a JSON body, the query of a postback or a row of a CSV. The three arrive in different shapes,
 * so `from()` reads them into the same plain values (text trimmed, a missing field empty) and the rules say what is valid.
 * An error is reported under the name of the field the buyer sent.
 */
final readonly class LeadForm
{
    /**
     * @param array<mixed, mixed>|string|null $meta
     */
    private function __construct(
        #[Phone(message: 'Phone must be a valid number with country code, like +4915112345678', incorrectInputMessage: 'Phone must be a valid number with country code, like +4915112345678')]
        public string $phone,
        #[Required(message: 'Email is required')]
        #[Email(message: 'Email is invalid')]
        #[DisposableEmail(message: 'Email is disposable', incorrectInputMessage: 'Email is invalid', skipOnEmpty: true)]
        public string $email,
        #[Regex('/^[A-Z]{2}$/', message: 'Country must be an ISO code, like DE')]
        public string $country_code,
        #[Length(min: 1, max: 64, lessThanMinMessage: 'Traffic source must be 1 to 64 characters', greaterThanMaxMessage: 'Traffic source must be 1 to 64 characters')]
        public string $traffic_source,
        #[Length(max: 64, skipOnEmpty: true, greaterThanMaxMessage: 'Age must be 1 to 64 characters')]
        public string $age,
        #[Length(max: 64, skipOnEmpty: true, greaterThanMaxMessage: 'Gender must be 1 to 64 characters')]
        public string $gender,
        #[Ip(message: 'IP is invalid', skipOnEmpty: true)]
        public string $ip,
        #[Required(message: 'First name is required')]
        #[Length(max: 120, greaterThanMaxMessage: 'Must be 120 characters or fewer')]
        public string $first_name,
        #[Required(message: 'Last name is required')]
        #[Length(max: 120, greaterThanMaxMessage: 'Must be 120 characters or fewer')]
        public string $last_name,
        #[Callback(method: 'checkVertical')]
        public string $vertical,
        #[Callback(method: 'checkIsTest')]
        public ?bool $is_test,
        #[Callback(method: 'checkMeta')]
        public array|string|null $meta,
        #[Regex('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', message: 'Team id must be the team UUID from the Team page', skipOnEmpty: true)]
        public string $team_id,
    ) {}

    /**
     * @param array<mixed, mixed> $body
     */
    public static function from(array $body): self
    {
        $meta = $body['meta'] ?? [];

        return new self(
            self::text($body, 'phone'),
            strtolower(self::text($body, 'email')),
            strtoupper(self::text($body, 'country_code')),
            strtolower(self::text($body, 'traffic_source')),
            strtolower(self::text($body, 'age')),
            strtolower(self::text($body, 'gender')),
            self::text($body, 'ip'),
            self::text($body, 'first_name'),
            self::text($body, 'last_name'),
            strtolower(self::text($body, 'vertical')),
            self::flag($body['is_test'] ?? false),
            is_array($meta) || is_string($meta) ? $meta : null,
            strtolower(self::text($body, 'team_id')),
        );
    }

    public function phone(): string
    {
        return $this->phone;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function country(): string
    {
        return $this->country_code;
    }

    public function trafficSource(): string
    {
        return $this->traffic_source;
    }

    public function age(): string
    {
        return $this->age;
    }

    public function gender(): string
    {
        return $this->gender;
    }

    public function ip(): string
    {
        return $this->ip;
    }

    public function firstName(): string
    {
        return $this->first_name;
    }

    public function lastName(): string
    {
        return $this->last_name;
    }

    public function vertical(): string
    {
        return $this->vertical;
    }

    public function isTest(): bool
    {
        return $this->is_test === true;
    }

    public function teamId(): ?string
    {
        return $this->team_id === '' ? null : $this->team_id;
    }

    /**
     * @return array<string, string>
     */
    public function meta(): array
    {
        return MetaMap::from($this->meta)->pairs();
    }

    public function checkVertical(): Result
    {
        $result = new Result();
        if (Vertical::tryFrom($this->vertical) === null) {
            $result->addError('Vertical must be one of: ' . implode(', ', array_column(Vertical::cases(), 'value')));
        }

        return $result;
    }

    public function checkIsTest(): Result
    {
        $result = new Result();
        if ($this->is_test === null) {
            $result->addError('Must be true or false');
        }

        return $result;
    }

    public function checkMeta(): Result
    {
        $result = new Result();
        try {
            MetaMap::from($this->meta);
        } catch (InvalidArgumentException $exception) {
            $result->addError($exception->getMessage());
        }

        return $result;
    }

    /**
     * @param array<mixed, mixed> $body
     */
    private static function text(array $body, string $key): string
    {
        $value = $body[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    /**
     * A JSON boolean, or its text form from a postback or a CSV cell. Null is anything else.
     */
    private static function flag(mixed $value): ?bool
    {
        if (is_string($value)) {
            $value = strtolower(trim($value));
        }

        return match (true) {
            $value === true, $value === 1, $value === 'true', $value === '1' => true,
            $value === false, $value === 0, $value === 'false', $value === '0', $value === '' => false,
            default => null,
        };
    }
}
