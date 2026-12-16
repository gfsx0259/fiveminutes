import { countryName } from '@/countries'
import { genderLabel, modelLabel, trafficLabel, verticalLabel } from '@/marketOptions'
import { clockIn, dayIn } from '@/zonedPeriod'

export const rotationAxisOptions = [
  { title: 'Vertical', value: 'vertical', onLead: true },
  { title: 'Country', value: 'country', onLead: true },
  { title: 'Traffic source', value: 'traffic_source', onLead: true },
  { title: 'Payment model', value: 'payment_model', onLead: false },
  { title: 'Age', value: 'age', onLead: true },
  { title: 'Gender', value: 'gender', onLead: true },
]

/** A lead carries this value. Payment model does not: its folders are tried in a fixed order. */
export function rotationAxisOnLead(axis: string): boolean {
  return rotationAxisOptions.find((item) => item.value === axis)?.onLead !== false
}

export interface RotationOrder {
  id: string
  stock: boolean
  serviceOn: string | null
  volume: number
  supplied: number
  status: string
  partnerId: string
  partnerEmail: string
  partnerCompany: string
  openedBy: string
  timezone: string
  opensAt: string
  closesAt: string
  /** Used to dedupe shared offer pools under a folder. */
  presetId?: string
  geo?: string
  /** Approved day offers covering this order (same preset + geo + day). */
  offerApproved?: number
  /** Pending applications that would cover this order. */
  offerPending?: number
  /** Sum of approved offer volumes. */
  offerVolume?: number
  /** Remaining seats on approved offers. */
  offerRemaining?: number
}

export interface OfferCoverage {
  approved: number
  pending: number
  volume: number
  remaining: number
}

export function orderOfferCoverage(order: RotationOrder): OfferCoverage {
  return {
    approved: order.offerApproved ?? 0,
    pending: order.offerPending ?? 0,
    volume: order.offerVolume ?? 0,
    remaining: order.offerRemaining ?? 0,
  }
}

/** How much of the open order seats are backed by approved offer room (0–1+). */
export function orderOfferCoverRatio(order: RotationOrder): number {
  const need = Math.max(0, order.volume - order.supplied)
  if (need <= 0) {
    return 1
  }
  return orderOfferCoverage(order).remaining / need
}

export type OfferCoverTone = 'red' | 'yellow' | 'green'

/** Traffic-light for offer cover %: ≤50 red, under 90 yellow, else green (may exceed 100). */
export function offerCoverTone(pct: number): OfferCoverTone {
  if (pct <= 50) {
    return 'red'
  }
  if (pct < 90) {
    return 'yellow'
  }
  return 'green'
}

export function offerCoverPct(remaining: number, need: number): number {
  if (need <= 0) {
    return 100
  }
  return Math.round((remaining / need) * 100)
}

export function offerCoverIcon(tone: OfferCoverTone): string {
  if (tone === 'red') {
    return 'mdi-close-circle-outline'
  }
  if (tone === 'yellow') {
    return 'mdi-alert-circle-outline'
  }
  return 'mdi-check-circle-outline'
}

export type RotationDeliveryChip = 'live' | 'wait' | 'stock'

export function rotationPartner(order: RotationOrder): { name: string, who: string } {
  const name = order.partnerCompany || order.partnerEmail || 'Partner'
  const who = order.openedBy || order.partnerEmail
  return { name, who: who === name ? '' : who }
}

function minutesOf(hm: string): number {
  const [hours = 0, minutes = 0] = hm.split(':').map(Number)
  return hours * 60 + minutes
}

function dayDiffIso(from: string, to: string): number {
  const a = Date.parse(`${from}T00:00:00Z`)
  const b = Date.parse(`${to}T00:00:00Z`)
  if (!Number.isFinite(a) || !Number.isFinite(b)) {
    return 0
  }
  return Math.round((b - a) / 86_400_000)
}

/** Live = day order accepting leads right now in its call-center timezone. */
export function rotationDeliveryChip(order: RotationOrder, now = Date.now()): RotationDeliveryChip {
  if (order.stock) {
    return 'stock'
  }
  const zone = order.timezone || 'UTC'
  if (!order.serviceOn || order.serviceOn !== dayIn(now, zone)) {
    return 'wait'
  }
  const clock = clockIn(now, zone)
  const at = clock.hour * 60 + clock.minute
  const opens = minutesOf(order.opensAt)
  const closes = minutesOf(order.closesAt)
  if (at >= opens && at < closes) {
    return 'live'
  }
  return 'wait'
}

export function orderFillRatio(order: RotationOrder): number {
  if (order.volume <= 0) {
    return 1
  }
  return Math.max(0, Math.min(1, order.supplied / order.volume))
}

/**
 * Minutes until closesAt on the order's service day in its CC timezone.
 * Negative when past close; null when the window is unknown.
 */
export function orderMinutesToClose(order: RotationOrder, now = Date.now()): number | null {
  if (!order.serviceOn || !order.closesAt) {
    return null
  }
  const zone = order.timezone || 'UTC'
  const clock = clockIn(now, zone)
  const nowMin = clock.hour * 60 + clock.minute
  const closes = minutesOf(order.closesAt)
  return dayDiffIso(dayIn(now, zone), order.serviceOn) * 24 * 60 + (closes - nowMin)
}

export type OrderHealth = 'green' | 'yellow' | 'red'

/**
 * Traffic-light for day orders that still take leads.
 * Red: under 1h to close and fill under 50%. Green: fill ≥70%, or ≥8h left, or not started yet.
 * Yellow: live under half, or under 3h left below 70%. Finished/paused/stock → null.
 */
export function orderHealth(order: RotationOrder, now = Date.now()): OrderHealth | null {
  if (order.stock) {
    return null
  }
  if ((order.status || 'in_progress') !== 'in_progress') {
    return null
  }
  const fill = orderFillRatio(order)
  const toClose = orderMinutesToClose(order, now)
  const chip = rotationDeliveryChip(order, now)

  if (toClose !== null && toClose >= 0 && toClose < 60 && fill < 0.5) {
    return 'red'
  }
  if (fill >= 0.7) {
    return 'green'
  }
  if (toClose !== null && toClose >= 8 * 60) {
    return 'green'
  }
  if (chip === 'wait' && (toClose === null || toClose > 60)) {
    return 'green'
  }
  if (chip === 'live' && fill < 0.5) {
    return 'yellow'
  }
  if (toClose !== null && toClose >= 0 && toClose < 3 * 60 && fill < 0.7) {
    return 'yellow'
  }
  return 'green'
}

export interface RotationPreset {
  id: string
  country: string
  trafficSource: string
  age: string
  gender: string
  vertical: string
  paymentModel: string
  orders: RotationOrder[]
}

export interface RotationNode {
  axis: string
  value: string
  children?: RotationNode[]
  presets?: RotationPreset[]
}

export function rotationAxisLabel(axis: string): string {
  return rotationAxisOptions.find((item) => item.value === axis)?.title ?? axis
}

export function rotationValueLabel(axis: string, value: string): string {
  if (axis === 'vertical') {
    return verticalLabel(value)
  }
  if (axis === 'country') {
    return countryName(value)
  }
  if (axis === 'traffic_source') {
    return trafficLabel(value)
  }
  if (axis === 'payment_model') {
    return modelLabel(value)
  }
  if (axis === 'age') {
    return value || '*'
  }
  if (axis === 'gender') {
    return genderLabel(value)
  }
  return value
}

export interface RotationCap {
  supplied: number
  volume: number
}

/** Supplied and volume of every in-progress order under a folder or preset. */
export function ordersCap(orders: RotationOrder[]): RotationCap {
  return orders.reduce(
    (cap, order) => ({
      supplied: cap.supplied + order.supplied,
      volume: cap.volume + order.volume,
    }),
    { supplied: 0, volume: 0 },
  )
}

export function nodeCap(node: RotationNode): RotationCap {
  const cap = { supplied: 0, volume: 0 }
  for (const child of node.children ?? []) {
    const nested = nodeCap(child)
    cap.supplied += nested.supplied
    cap.volume += nested.volume
  }
  for (const preset of node.presets ?? []) {
    const nested = ordersCap(preset.orders)
    cap.supplied += nested.supplied
    cap.volume += nested.volume
  }
  return cap
}

export function ordersOfferCoverage(orders: RotationOrder[]): OfferCoverage {
  // Offers are shared by preset + geo + day — count each pool once under a folder.
  const seen = new Set<string>()
  const sum = { approved: 0, pending: 0, volume: 0, remaining: 0 }
  for (const order of orders) {
    const key = `${order.presetId ?? ''}|${(order.geo ?? '').toUpperCase()}|${order.serviceOn ?? ''}`
    if (seen.has(key)) {
      continue
    }
    seen.add(key)
    const part = orderOfferCoverage(order)
    sum.approved += part.approved
    sum.pending += part.pending
    sum.volume += part.volume
    sum.remaining += part.remaining
  }
  return sum
}

export function nodeOfferCoverage(node: RotationNode): OfferCoverage {
  const sum = { approved: 0, pending: 0, volume: 0, remaining: 0 }
  for (const child of node.children ?? []) {
    const nested = nodeOfferCoverage(child)
    sum.approved += nested.approved
    sum.pending += nested.pending
    sum.volume += nested.volume
    sum.remaining += nested.remaining
  }
  for (const preset of node.presets ?? []) {
    const nested = ordersOfferCoverage(preset.orders)
    sum.approved += nested.approved
    sum.pending += nested.pending
    sum.volume += nested.volume
    sum.remaining += nested.remaining
  }
  return sum
}

/** Open seats still needed under this folder. */
export function nodeOpenSeats(node: RotationNode): number {
  const cap = nodeCap(node)
  return Math.max(0, cap.volume - cap.supplied)
}

export function presetRemainder(preset: RotationPreset, axes: string[]): string {
  const parts: string[] = []
  if (!axes.includes('vertical')) {
    parts.push(verticalLabel(preset.vertical))
  }
  if (!axes.includes('country')) {
    parts.push(preset.country)
  }
  if (!axes.includes('traffic_source')) {
    parts.push(trafficLabel(preset.trafficSource))
  }
  if (!axes.includes('payment_model')) {
    parts.push(modelLabel(preset.paymentModel))
  }
  if (!axes.includes('age')) {
    parts.push(preset.age || '*')
  }
  if (!axes.includes('gender')) {
    parts.push(genderLabel(preset.gender))
  }
  return parts.join(' · ')
}
