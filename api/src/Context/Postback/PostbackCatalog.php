<?php

declare(strict_types=1);

namespace App\Context\Postback;

use App\Clock;
use App\Context\User\UserRole;

final readonly class PostbackCatalog
{
    public function __construct(
        private PostbackPayloads $payloads,
        private Clock $clock,
    ) {}

    /**
     * @return array{events: list<array<string, mixed>>, filterFields: list<string>, methods: list<string>}
     */
    public function describe(UserRole $role): array
    {
        $events = [];
        $at = $this->clock->now();
        foreach (PostbackEvent::cases() as $event) {
            if (!$event->isFor($role)) {
                continue;
            }
            $sample = $this->payloads->sample($event, $at);
            $events[] = [
                'event' => $event->value,
                'label' => $event->label(),
                'description' => $event->description(),
                'macros' => array_map(
                    static fn (string $macro): array => ['name' => $macro, 'sample' => $sample->get($macro)],
                    $event->macros(),
                ),
            ];
        }

        return [
            'events' => $events,
            'filterFields' => PostbackFilter::FIELDS,
            'methods' => Postback::METHODS,
        ];
    }
}
