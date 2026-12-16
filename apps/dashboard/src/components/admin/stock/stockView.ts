import { SHELF_HORIZON_MINUTES, SHELF_ZONES, runwayDays, type DeskAccount, type DeskStockLot, type DeskWorld, type Model } from '@/desk'
import type { ShelfAgePolicy } from '@/stores/market'

export const LEAVING = 'leaving'
export const LEAVING_WINDOW_MINUTES = 360

export interface StockZone {
  id: string
  title: string
  fromMinutes: number
  toMinutes: number | null
  discountPercent: number
  onShelf: boolean
}

export interface StockPolicy {
  horizonMinutes: number
  zones: StockZone[]
}

export interface AgeSegment {
  id: string
  title: string
  fromMinutes: number
  toMinutes: number
  discountPercent: number
  onShelf: boolean
  color: string
}

export interface SegmentSlice {
  segment: AgeSegment
  count: number
  priceCents: number
  valueCents: number
}

export interface LotStats {
  lot: DeskStockLot
  count: number
  slices: SegmentSlice[]
  leaving: number
  live: number
  valueCents: number
  leavingValueCents: number
}

export interface GroupRow {
  key: string
  title: string
  lots: number
  count: number
  leaving: number
  valueCents: number
  slices: SegmentSlice[]
}

export type GroupBy = 'country' | 'supplier' | 'vertical'

const ZONE_COLORS: Record<string, string> = {
  live: 'var(--lm-primary)',
  fresh: 'var(--stock-fresh)',
  good: 'var(--stock-aged)',
  expired: 'var(--stock-expired)',
  [LEAVING]: 'color-mix(in srgb, var(--stock-expired) 55%, var(--lm-foreground))',
}

export const DEFAULT_POLICY: StockPolicy = {
  horizonMinutes: SHELF_HORIZON_MINUTES,
  zones: SHELF_ZONES.map((zone) => ({ ...zone })),
}

export function policyFromApi(policy: ShelfAgePolicy | null | undefined): StockPolicy | null {
  if (!policy || !Array.isArray(policy.zones) || policy.zones.length === 0 || !(policy.horizonMinutes > 0)) return null
  const zones = policy.zones
    .map((zone) => ({
      id: zone.id,
      title: zone.label,
      fromMinutes: zone.startMinutes,
      toMinutes: zone.endMinutes,
      discountPercent: zone.discountPercent,
      onShelf: zone.sellableOnShelf,
    }))
    .sort((left, right) => left.fromMinutes - right.fromMinutes)
  return { horizonMinutes: policy.horizonMinutes, zones }
}

export function segmentsOf(policy: StockPolicy): AgeSegment[] {
  const edge = Math.max(0, policy.horizonMinutes - LEAVING_WINDOW_MINUTES)
  const segments: AgeSegment[] = []
  for (const zone of policy.zones) {
    const to = Math.min(zone.toMinutes ?? policy.horizonMinutes, edge)
    if (to <= zone.fromMinutes) continue
    segments.push({
      id: zone.id,
      title: zone.title,
      fromMinutes: zone.fromMinutes,
      toMinutes: to,
      discountPercent: zone.discountPercent,
      onShelf: zone.onShelf,
      color: ZONE_COLORS[zone.id] ?? 'var(--lm-muted)',
    })
  }
  const last = zoneAt(policy, edge)
  segments.push({
    id: LEAVING,
    title: 'Leaving soon',
    fromMinutes: edge,
    toMinutes: policy.horizonMinutes,
    discountPercent: last.discountPercent,
    onShelf: last.onShelf,
    color: ZONE_COLORS[LEAVING],
  })
  return segments
}

function zoneAt(policy: StockPolicy, minutes: number): StockZone {
  return policy.zones.find((zone) => minutes >= zone.fromMinutes && (zone.toMinutes === null || minutes < zone.toMinutes))
    ?? policy.zones[policy.zones.length - 1]
}

function segmentIndex(segments: AgeSegment[], minutes: number): number {
  const index = segments.findIndex((segment) => minutes >= segment.fromMinutes && minutes < segment.toMinutes)
  return index === -1 ? segments.length - 1 : index
}

export function zonePriceCents(baseCents: number, discountPercent: number): number {
  return Math.round((baseCents * (100 - discountPercent)) / 100)
}

function emptySlices(segments: AgeSegment[], baseCents: number): SegmentSlice[] {
  return segments.map((segment) => ({ segment, count: 0, priceCents: zonePriceCents(baseCents, segment.discountPercent), valueCents: 0 }))
}

export function lotStats(lot: DeskStockLot, segments: AgeSegment[], now: number): LotStats {
  const slices = emptySlices(segments, lot.basePriceCents)
  for (const at of lot.addedAt) {
    slices[segmentIndex(segments, Math.max(0, (now - at) / 60_000))].count += 1
  }
  let valueCents = 0
  let leavingValueCents = 0
  let leaving = 0
  let live = 0
  for (const slice of slices) {
    slice.valueCents = slice.segment.onShelf ? slice.count * slice.priceCents : 0
    valueCents += slice.valueCents
    if (slice.segment.id === LEAVING) {
      leaving += slice.count
      leavingValueCents += slice.valueCents
    }
    if (!slice.segment.onShelf) live += slice.count
  }
  return { lot, count: Math.max(lot.count, lot.addedAt.length), slices, leaving, live, valueCents, leavingValueCents }
}

/** Live admin stock row from GET /admin/stock (pre-aggregated slices). */
export interface AdminStockLotDto {
  id: string
  buyerId: string
  buyerEmail: string
  country: string
  vertical: string
  paymentModel: string
  basePriceCents: number
  /** false when a stock_hidden_lots row exists for this lot */
  onSale: boolean
  soldFromStock: number
  count: number
  leaving: number
  live: number
  valueCents: number
  leavingValueCents: number
  slices: Array<{
    id: string
    count: number
    discountPercent: number
    onShelf: boolean
    priceCents: number
    valueCents: number
  }>
}

export function lotStatsFromApi(lot: AdminStockLotDto, segments: AgeSegment[]): LotStats {
  const model = (lot.paymentModel.toUpperCase() === 'CPA' ? 'CPA' : 'CPL') as Model
  const demoLot: DeskStockLot = {
    id: lot.id,
    vertical: lot.vertical,
    country: lot.country,
    model,
    buyerId: lot.buyerId,
    addedAt: [],
    count: lot.count,
    leaving: lot.leaving,
    basePriceCents: lot.basePriceCents,
    priceCents: lot.basePriceCents,
    onSale: lot.onSale,
    soldFromStock: lot.soldFromStock,
  }
  const byId = new Map(lot.slices.map((slice) => [slice.id, slice]))
  const slices = segments.map((segment) => {
    const row = byId.get(segment.id)
    return {
      segment,
      count: row?.count ?? 0,
      priceCents: row?.priceCents ?? zonePriceCents(lot.basePriceCents, segment.discountPercent),
      valueCents: row?.valueCents ?? 0,
    }
  })
  return {
    lot: demoLot,
    count: lot.count,
    slices,
    leaving: lot.leaving,
    live: lot.live,
    valueCents: lot.valueCents,
    leavingValueCents: lot.leavingValueCents,
  }
}

export function minutesText(minutes: number): string {
  if (minutes < 60) return `${Math.max(1, Math.round(minutes))}\u00a0min`
  const hours = minutes / 60
  if (hours < 10 && !Number.isInteger(Math.round(hours * 10) / 10)) return `${(Math.round(hours * 10) / 10).toFixed(1)}\u00a0h`
  return `${Math.round(hours)}\u00a0h`
}

export function rangeText(from: number, to: number): string {
  if (to <= 60) return `${from}–${to}\u00a0min`
  if (from === 0 || from >= 60) return `${Math.round(from / 60)}–${minutesText(to)}`
  return `${minutesText(from)} – ${minutesText(to)}`
}

export function lotTitle(lot: DeskStockLot): string {
  return `${lot.country} · ${lot.vertical} · ${lot.model}`
}

export function countText(count: number, one: string, many: string): string {
  return `${count.toLocaleString('en-US')} ${count === 1 ? one : many}`
}

export function shareText(part: number, whole: number): string {
  if (whole === 0) return '0%'
  const value = (part / whole) * 100
  return value > 0 && value < 1 ? '<1%' : `${Math.round(value)}%`
}

export function ageRows(segments: AgeSegment[], stats: LotStats[]): SegmentSlice[] {
  const rows = segments.map((segment) => ({ segment, count: 0, priceCents: 0, valueCents: 0 }))
  for (const item of stats) {
    item.slices.forEach((slice, index) => {
      rows[index].count += slice.count
      if (item.lot.onSale) rows[index].valueCents += slice.valueCents
    })
  }
  return rows
}

export function shelfPills(slices: SegmentSlice[]): SegmentSlice[] {
  const pills: SegmentSlice[] = []
  for (const slice of slices) {
    if (!slice.segment.onShelf || slice.count === 0) continue
    const previous = pills.at(-1)
    if (slice.segment.id === LEAVING && previous && previous.priceCents === slice.priceCents) {
      pills[pills.length - 1] = { ...previous, count: previous.count + slice.count, valueCents: previous.valueCents + slice.valueCents }
      continue
    }
    pills.push({ ...slice })
  }
  return pills
}

export function removalOf(lot: DeskStockLot, segments: AgeSegment[], olderThanMinutes: number, now: number): { count: number, valueCents: number } {
  let count = 0
  let valueCents = 0
  for (const at of lot.addedAt) {
    const minutes = (now - at) / 60_000
    if (minutes < olderThanMinutes) continue
    count += 1
    const segment = segments[segmentIndex(segments, minutes)]
    if (segment.onShelf) valueCents += zonePriceCents(lot.basePriceCents, segment.discountPercent)
  }
  return { count, valueCents }
}

/** Removal preview for live lots (bucket slices) or demo lots (addedAt). */
export function removalFromStats(item: LotStats, olderThanMinutes: number, now: number): { count: number, valueCents: number } {
  if (item.lot.addedAt.length > 0) {
    return removalOf(item.lot, item.slices.map((slice) => slice.segment), olderThanMinutes, now)
  }
  let count = 0
  let valueCents = 0
  for (const slice of item.slices) {
    const from = slice.segment.fromMinutes
    const to = slice.segment.toMinutes
    if (to <= olderThanMinutes) continue
    const span = Math.max(1, to - from)
    const n = from >= olderThanMinutes
      ? slice.count
      : Math.round(slice.count * ((to - olderThanMinutes) / span))
    if (n < 1) continue
    count += n
    if (slice.segment.onShelf) valueCents += n * slice.priceCents
  }
  return { count, valueCents }
}

export function oldFromMinutes(policy: StockPolicy): number {
  return policy.zones.at(-1)?.fromMinutes ?? LEAVING_WINDOW_MINUTES
}

export interface SupplierQuality {
  id: string
  total: number
  old: number
  share: number
  lots: number
}

export function supplierQuality(stats: LotStats[], oldFrom: number, now: number): SupplierQuality[] {
  const rows = new Map<string, SupplierQuality>()
  for (const item of stats) {
    const row = rows.get(item.lot.buyerId) ?? { id: item.lot.buyerId, total: 0, old: 0, share: 0, lots: 0 }
    row.total += item.count
    row.lots += 1
    if (item.lot.addedAt.length > 0) {
      row.old += item.lot.addedAt.filter((at) => (now - at) / 60_000 >= oldFrom).length
    } else {
      row.old += item.slices
        .filter((slice) => slice.segment.fromMinutes >= oldFrom)
        .reduce((sum, slice) => sum + slice.count, 0)
    }
    rows.set(item.lot.buyerId, row)
  }
  return [...rows.values()]
    .map((row) => ({ ...row, share: row.total ? row.old / row.total : 0 }))
    .sort((left, right) => right.share - left.share || right.total - left.total)
}

export interface BuyerCandidate {
  account: DeskAccount
  balanceCents: number
  runway: number | null
  tight: boolean
}

export interface LeavingGroup {
  key: string
  country: string
  vertical: string
  model: Model
  leads: number
  valueCents: number
  buyers: BuyerCandidate[]
}

export function runwayText(days: number | null): string {
  if (days === null) return 'no recent spend'
  if (days < 1) return 'less than a day'
  const value = days < 10 ? (Math.round(days * 10) / 10).toFixed(1) : String(Math.round(days))
  return `${value}\u00a0days`
}

export function leavingGroups(stats: LotStats[], partners: DeskAccount[], world: DeskWorld): LeavingGroup[] {
  const groups = new Map<string, LeavingGroup>()
  for (const item of stats) {
    if (item.leaving === 0 || !item.lot.onSale) continue
    const { country, vertical, model } = item.lot
    const key = `${country}-${vertical}-${model}`
    const group = groups.get(key) ?? { key, country, vertical, model, leads: 0, valueCents: 0, buyers: [] }
    group.leads += item.leaving
    group.valueCents += item.leavingValueCents
    groups.set(key, group)
  }
  for (const group of groups.values()) {
    group.buyers = partners
      .filter((partner) => partner.status === 'active' && partner.countries.includes(group.country) && partner.verticals.includes(group.vertical))
      .map((account) => {
        const runway = runwayDays(world, account)
        return { account, balanceCents: account.balanceCents, runway, tight: account.balanceCents <= 0 || (runway !== null && runway < 2) }
      })
      .sort((left, right) => Number(left.tight) - Number(right.tight) || right.balanceCents - left.balanceCents)
  }
  return [...groups.values()].sort((left, right) => right.valueCents - left.valueCents)
}
