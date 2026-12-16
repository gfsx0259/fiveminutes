import type { CapRow, OfferRow } from '@/stores/market'

export function utcToday(): string {
  return new Date().toISOString().slice(0, 10)
}

export function utcTomorrow(): string {
  const day = new Date(`${utcToday()}T00:00:00.000Z`)
  day.setUTCDate(day.getUTCDate() + 1)
  return day.toISOString().slice(0, 10)
}

export function isExpired(serviceOn: string | null): boolean {
  return serviceOn !== null && serviceOn.slice(0, 10) < utcToday()
}

/** Table / details label for a day demand (UTC), or Stock when there is no service day. */
export function serviceDayLabel(serviceOn: string | null): string {
  if (serviceOn === null || serviceOn === '') return 'Stock'
  const day = serviceOn.slice(0, 10)
  if (day === utcToday()) return 'Today'
  if (day === utcTomorrow()) return 'Tomorrow'
  return day
}

export function capKey(presetId: string, serviceOn: string | null): string {
  return `${presetId}|${serviceOn ?? 'stock'}`
}

/** Leads this buyer has already reserved and not yet delivered on this preset and day. A finished offer holds nothing. */
export function heldVolume(offers: OfferRow[], presetId: string, serviceOn: string | null): number {
  const key = capKey(presetId, serviceOn)
  let held = 0
  for (const offer of offers) {
    if (capKey(offer.presetId, offer.serviceOn) !== key) continue
    if (offer.status !== 'pending' && offer.status !== 'approved') continue
    held += Math.max(0, offer.volume - offer.supplied)
  }
  return held
}

export function unclaimed(offers: OfferRow[], volume: number, supplied: number, presetId: string, serviceOn: string | null): number {
  return Math.max(0, volume - supplied - heldVolume(offers, presetId, serviceOn))
}

export function availableCaps(caps: CapRow[], offers: OfferRow[]): CapRow[] {
  return caps.filter((cap) => !cap.stock && unclaimed(offers, cap.volume, cap.supplied, cap.presetId, cap.serviceOn) > 0)
}
