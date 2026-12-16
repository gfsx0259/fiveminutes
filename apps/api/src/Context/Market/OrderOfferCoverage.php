<?php

declare(strict_types=1);

namespace App\Context\Market;

/**
 * How approved/pending day offers cover a day order (same preset + geo + service day).
 */
final readonly class OrderOfferCoverage
{
    /**
     * @param iterable<Offer> $offers
     * @return array<string, list<Offer>> keyed preset|GEO|Y-m-d
     */
    public static function index(iterable $offers): array
    {
        $index = [];
        foreach ($offers as $offer) {
            if (!$offer instanceof Offer || $offer->isStock()) {
                continue;
            }
            $status = $offer->getStatus();
            if ($status !== OfferStatus::Approved && $status !== OfferStatus::Pending) {
                continue;
            }
            $day = $offer->getServiceOn()?->format('Y-m-d');
            if ($day === null) {
                continue;
            }
            $key = self::key($offer->getPresetId(), $offer->getGeo(), $day);
            $index[$key][] = $offer;
        }

        return $index;
    }

    /**
     * @param array<string, list<Offer>> $index
     * @return array{approved: int, pending: int, volume: int, remaining: int}
     */
    public static function forOrder(Order $order, array $index): array
    {
        $empty = ['approved' => 0, 'pending' => 0, 'volume' => 0, 'remaining' => 0];
        if ($order->isStock()) {
            return $empty;
        }
        $day = $order->getServiceOn()?->format('Y-m-d');
        if ($day === null) {
            return $empty;
        }
        $approved = 0;
        $pending = 0;
        $volume = 0;
        $remaining = 0;
        foreach ($index[self::key($order->getPresetId(), $order->getGeo(), $day)] ?? [] as $offer) {
            if ($offer->getStatus() === OfferStatus::Pending) {
                $pending++;
                continue;
            }
            if ($offer->getStatus() !== OfferStatus::Approved) {
                continue;
            }
            $approved++;
            $volume += $offer->getVolume();
            $remaining += max(0, $offer->getVolume() - $offer->getSuppliedCount());
        }

        return [
            'approved' => $approved,
            'pending' => $pending,
            'volume' => $volume,
            'remaining' => $remaining,
        ];
    }

    private static function key(string $presetId, string $geo, string $day): string
    {
        return $presetId . '|' . strtoupper($geo) . '|' . $day;
    }
}
