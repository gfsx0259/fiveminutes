<?php

declare(strict_types=1);

namespace App\Context\Report;

use App\Context\Admin\EventTarget;

final readonly class ActivityTargets
{
    /**
     * @return array{kind: string, id: string, label: string, path: string}
     */
    public function payload(EventTarget $target): array
    {
        return [
            'kind' => $target->kind,
            'id' => $target->id,
            'label' => $target->label,
            'path' => $this->path($target->kind, $target->id),
        ];
    }

    public function path(string $kind, string $id): string
    {
        return match ($kind) {
            'account' => '/companies?account=' . $id,
            'stock' => '/warehouse',
            'setting' => preg_match('/^[0-9a-f-]{36}$/', $id) === 1 ? '/adapters' : '/settings',
            'preset' => '/presets',
            'order' => '/orders',
            'lead' => '/leads',
            'delivery' => '/deliveries',
            'wallet' => '/wallets?wallet=' . $id,
            'request' => '/approvals?tab=decided',
            default => '/activity',
        };
    }
}
