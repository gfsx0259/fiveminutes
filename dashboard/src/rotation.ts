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
