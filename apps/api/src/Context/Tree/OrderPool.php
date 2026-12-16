<?php

declare(strict_types=1);

namespace App\Context\Tree;

use App\Context\Market\CallWindow;
use App\Context\Market\Order;
use App\Value\MetaMap;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Redis;

final readonly class OrderPool
{
    private const int SOLD_TTL_SECONDS = 172800;

    public function __construct(
        private Redis $redis,
        private KeySchema $keys,
    ) {}

    public function publish(Order $order, DateTimeImmutable $now): void
    {
        $organizationId = $order->getOrganizationId();
        $pool = $this->keys->pool($organizationId, $order->getPresetId());
        if (!$order->hasRoom()) {
            $this->remove($organizationId, $order->getPresetId(), $order->getId());

            return;
        }

        $window = new CallWindow($order->getOpensAt(), $order->getClosesAt());
        $serviceOn = $order->getServiceOn();
        [$opens, $closes] = $serviceOn === null || $order->isStock() ? ['', ''] : $window->span($order->getTimezone(), $serviceOn);
        $this->redis->hMSet($this->keys->data($organizationId, $order->getId()), [
            'partner_id' => $order->getPartnerId(),
            'preset_id' => $order->getPresetId(),
            'rate' => (string) $order->getPriceCents(),
            'availability_utc' => $window->availabilityUtc($order->getTimezone(), $order->getServiceOn()),
            'capacity' => (string) $order->getVolume(),
            'geo' => $order->getGeo(),
            'date' => $serviceOn === null ? '' : $serviceOn->format('Y-m-d'),
            'stock' => $order->isStock() ? '1' : '0',
            'meta' => MetaMap::from($order->getMeta())->canonical(),
            'opens_utc' => (string) $opens,
            'closes_utc' => (string) $closes,
            'day' => (string) $this->soldDay($order, $now),
        ]);
        $this->redis->sAdd($pool, $order->getId());
        $this->redis->setex(
            $this->keys->sold($organizationId, $order->getId(), $this->soldDay($order, $now)),
            self::SOLD_TTL_SECONDS,
            (string) $order->getSuppliedCount(),
        );
    }

    public function release(string $organizationId, string $orderId, int $localDay): void
    {
        $key = $this->keys->sold($organizationId, $orderId, $localDay);
        $left = $this->redis->decr($key);
        if ($left < 0) {
            $this->redis->set($key, '0');
        }
    }

    public function remove(string $organizationId, string $presetId, string $orderId): void
    {
        $this->redis->del($this->keys->data($organizationId, $orderId));
        $this->redis->sRem($this->keys->pool($organizationId, $presetId), $orderId);
    }

    public function forget(string $organizationId, string $orderId): void
    {
        $presetId = $this->redis->hGet($this->keys->data($organizationId, $orderId), 'preset_id');
        if (is_string($presetId) && $presetId !== '') {
            $this->remove($organizationId, $presetId, $orderId);
        }
    }

    /**
     * @return Collection<int, PooledOrder>
     */
    public function members(string $organizationId): Collection
    {
        $members = [];
        $cursor = null;
        do {
            $pools = $this->redis->scan($cursor, $this->keys->pool($organizationId, '*'), 500);
            foreach (is_array($pools) ? $pools : [] as $pool) {
                $presetId = $this->keys->presetOf($organizationId, (string) $pool);
                foreach ($this->redis->sMembers((string) $pool) as $orderId) {
                    $members[$presetId . $orderId] = new PooledOrder($presetId, (string) $orderId);
                }
            }
        } while ((int) $cursor !== 0);

        return new ArrayCollection(array_values($members));
    }

    public function localDay(DateTimeImmutable $at): int
    {
        return intdiv($at->getTimestamp(), 86400);
    }

    private function soldDay(Order $order, DateTimeImmutable $now): int
    {
        $serviceOn = $order->getServiceOn();
        if ($serviceOn === null || $order->isStock()) {
            return $this->localDay($now);
        }

        return $this->localDay(new DateTimeImmutable($serviceOn->format('Y-m-d'), new DateTimeZone('UTC')));
    }
}
