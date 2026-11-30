<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Context\Lead\Lead;
use App\Context\Lead\LeadStatus;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonException;

final readonly class PostbackPayloads
{
    public function forLead(PostbackEvent $event, Lead $lead, DateTimeInterface $at): PostbackPayload
    {
        $sold = $lead->getSellerId() !== null;

        $values = [
            'event.name' => $event->value,
            'event.at' => $this->time($at),
            'lead.uuid' => $lead->getUuid(),
            'lead.email' => $lead->getEmail(),
            'lead.phone' => $lead->getPhone(),
            'lead.first_name' => $lead->getFirstName(),
            'lead.last_name' => $lead->getLastName(),
            'lead.country_code' => $lead->getCountry(),
            'lead.traffic_source' => $lead->getTrafficSource(),
            'lead.vertical' => $lead->getVertical(),
            'lead.age' => $lead->getAge(),
            'lead.gender' => $lead->getGender(),
            'lead.ip' => $lead->getIp(),
            'lead.status' => $lead->getStatus()->value,
            'lead.is_test' => $lead->isTest() ? '1' : '0',
            'lead.created_at' => $this->time($lead->getCreatedAt()),
            'lead.price' => $sold ? number_format($lead->getPriceCents() / 100, 2, '.', '') : '',
            'lead.order_id' => $lead->getOrderId() ?? '',
            'lead.sold_at' => $lead->getSoldAt() === null ? '' : $this->time($lead->getSoldAt()),
        ];
        if ($event === PostbackEvent::Converted) {
            $values['lead.deposit'] = $this->deposit($lead) ? 'yes' : 'no';
            $values['lead.client_status'] = $lead->getClientStatus();
        }

        return new PostbackPayload($values);
    }

    /**
     * @param array<mixed, mixed> $body
     * @param array<string, string> $errors
     */
    public function forRejection(array $body, array $errors, bool $isTest, DateTimeInterface $at): PostbackPayload
    {
        $values = [
            'event.name' => PostbackEvent::Rejected->value,
            'event.at' => $this->time($at),
            'lead.is_test' => $isTest ? '1' : '0',
        ];
        foreach (['email', 'phone', 'first_name', 'last_name', 'country_code', 'traffic_source', 'vertical', 'age', 'gender', 'ip'] as $field) {
            $value = $body[$field] ?? '';
            $values['lead.' . $field] = is_scalar($value) ? mb_substr((string) $value, 0, 255) : '';
        }
        try {
            $values['lead.errors'] = json_encode($errors, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException) {
            $values['lead.errors'] = '';
        }

        return new PostbackPayload($values);
    }

    public function sample(PostbackEvent $event, DateTimeInterface $at): PostbackPayload
    {
        $values = [
            'event.name' => $event->value,
            'event.at' => $this->time($at),
            'lead.uuid' => '7d1f0c52-3d52-4b7c-8f08-5c1d6f8f1a10',
            'lead.email' => 'ada@example.com',
            'lead.phone' => '+4915112345678',
            'lead.first_name' => 'Ada',
            'lead.last_name' => 'Lovelace',
            'lead.country_code' => 'DE',
            'lead.traffic_source' => 'facebook',
            'lead.vertical' => 'nutra',
            'lead.age' => '35-44',
            'lead.gender' => 'female',
            'lead.ip' => '192.0.2.10',
            'lead.status' => match ($event) {
                PostbackEvent::Rejected => '',
                PostbackEvent::Accepted => 'new',
                PostbackEvent::Sold => 'sold',
                PostbackEvent::Converted => 'approved',
            },
            'lead.is_test' => '1',
            'lead.created_at' => $this->time($at),
            'lead.price' => $event === PostbackEvent::Sold || $event === PostbackEvent::Converted ? '12.50' : '',
            'lead.order_id' => $event === PostbackEvent::Sold || $event === PostbackEvent::Converted ? '3b6a7c0e-9a0b-4d5e-8a3c-1f2e3d4c5b6a' : '',
            'lead.sold_at' => $event === PostbackEvent::Sold || $event === PostbackEvent::Converted ? $this->time($at) : '',
            'lead.errors' => $event === PostbackEvent::Rejected ? '{"phone":"Phone must be E.164, like +4915112345678"}' : '',
        ];
        if ($event === PostbackEvent::Converted) {
            $values['lead.deposit'] = 'yes';
            $values['lead.client_status'] = 'highpotencial';
        }
        if ($event === PostbackEvent::Rejected) {
            unset($values['lead.uuid'], $values['lead.created_at']);
        }

        return new PostbackPayload($values);
    }

    /**
     * The conversion verdict: the client's approve or reject wins, otherwise the deposit reported by the partner's CRM.
     */
    private function deposit(Lead $lead): bool
    {
        return match ($lead->getStatus()) {
            LeadStatus::Approved => true,
            LeadStatus::Rejected => false,
            default => $lead->hasClientDeposit(),
        };
    }

    private function time(DateTimeInterface $at): string
    {
        return DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
