import { DAY, HOUR, dailySpendCents, type AccountRole, type DemoDay, type DemoWorld } from '@/adminDemo'

export interface Slice {
  leads: number
  sold: number
  approved: number
  rejected: number
  waiting: number
  moneyCents: number
  feeCents: number
}

export interface MarketTotals {
  received: number
  sold: number
  unsold: number
  paidOnDelivery: number
  approved: number
  rejected: number
  waiting: number
  spendCents: number
  feeCents: number
  paidCents: number
}

export interface CountryTotals {
  country: string
  sold: number
  spendCents: number
}

export interface MoneyPosition {
  partnerBalanceCents: number
  dailySpendCents: number
  buyerBalanceCents: number
  heldCents: number
}

const PROFILE = [0.3, 0.24, 0.2, 0.2, 0.24, 0.34, 0.5, 0.72, 0.92, 1.04, 1.1, 1.14, 1.16, 1.2, 1.24, 1.28, 1.32, 1.34, 1.3, 1.22, 1.08, 0.9, 0.66, 0.44]
const RUNNING = PROFILE.reduce<number[]>((sums, weight) => [...sums, (sums[sums.length - 1] ?? 0) + weight], [0])

function mass(hours: number): number {
  const clamped = Math.max(0, Math.min(24, hours))
  const whole = Math.floor(clamped)
  return RUNNING[whole] + (whole < 24 ? PROFILE[whole] * (clamped - whole) : 0)
}

export function shareOf(day: number, from: number, to: number, until: number): number {
  const end = Math.min(day + DAY, until)
  const start = Math.max(day, from)
  const stop = Math.min(end, to)
  if (end <= day || stop <= start) return 0
  if (start === day && stop === end) return 1
  const total = mass((end - day) / HOUR)
  return total > 0 ? (mass((stop - day) / HOUR) - mass((start - day) / HOUR)) / total : 0
}

function emptySlice(): Slice {
  return { leads: 0, sold: 0, approved: 0, rejected: 0, waiting: 0, moneyCents: 0, feeCents: 0 }
}

export function rowsWithin(world: DemoWorld, from: number, to: number): DemoDay[] {
  return world.days.filter((row) => row.day + DAY > from && row.day < to)
}

export function slicesOf(rows: DemoDay[], from: number, to: number, until: number): Map<string, Slice> {
  const slices = new Map<string, Slice>()
  for (const row of rows) {
    const weight = shareOf(row.day, from, to, until)
    if (weight <= 0) continue
    const slice = slices.get(row.accountId) ?? emptySlice()
    slice.leads += row.leads * weight
    slice.sold += row.sold * weight
    slice.approved += row.approved * weight
    slice.rejected += row.rejected * weight
    slice.waiting += row.waiting * weight
    slice.moneyCents += row.moneyCents * weight
    slice.feeCents += row.feeCents * weight
    slices.set(row.accountId, slice)
  }
  return slices
}

export function rolesOf(world: DemoWorld): Map<string, AccountRole> {
  return new Map(world.accounts.map((account) => [account.id, account.role]))
}

export function marketOf(slices: Map<string, Slice>, roles: Map<string, AccountRole>): MarketTotals {
  const totals: MarketTotals = { received: 0, sold: 0, unsold: 0, paidOnDelivery: 0, approved: 0, rejected: 0, waiting: 0, spendCents: 0, feeCents: 0, paidCents: 0 }
  for (const [id, slice] of slices) {
    if (roles.get(id) === 'partner') {
      totals.spendCents += slice.moneyCents
      totals.feeCents += slice.feeCents
      continue
    }
    totals.received += slice.leads
    totals.sold += slice.sold
    totals.approved += slice.approved
    totals.rejected += slice.rejected
    totals.waiting += slice.waiting
    totals.paidCents += slice.moneyCents
  }
  totals.unsold = Math.max(0, totals.received - totals.sold)
  totals.paidOnDelivery = Math.max(0, totals.sold - totals.approved - totals.rejected - totals.waiting)
  return totals
}

export function countriesOf(world: DemoWorld, slices: Map<string, Slice>): CountryTotals[] {
  const byCountry = new Map<string, CountryTotals>()
  for (const account of world.accounts) {
    const slice = slices.get(account.id)
    if (account.role !== 'partner' || !slice || account.countries.length === 0) continue
    const weights = account.countries.map((_, index) => 1 / (index + 1))
    const sum = weights.reduce((total, weight) => total + weight, 0)
    account.countries.forEach((country, index) => {
      const share = weights[index] / sum
      const row = byCountry.get(country) ?? { country, sold: 0, spendCents: 0 }
      row.sold += slice.sold * share
      row.spendCents += slice.moneyCents * share
      byCountry.set(country, row)
    })
  }
  return [...byCountry.values()]
}

export function moneyPositionOf(world: DemoWorld): MoneyPosition {
  const position: MoneyPosition = { partnerBalanceCents: 0, dailySpendCents: 0, buyerBalanceCents: 0, heldCents: 0 }
  for (const account of world.accounts) {
    if (account.status === 'invited') continue
    if (account.role === 'partner') {
      position.partnerBalanceCents += account.balanceCents
      position.dailySpendCents += dailySpendCents(world, account.id)
    } else {
      position.buyerBalanceCents += account.balanceCents
      position.heldCents += account.heldCents
    }
  }
  return position
}

export function decidedRate(totals: Pick<MarketTotals, 'approved' | 'rejected'>): number | null {
  const decided = totals.approved + totals.rejected
  return decided >= 0.5 ? totals.approved / decided : null
}

export function count(value: number): string {
  return Math.round(value).toLocaleString('en-US')
}

export function plural(value: number, one: string, many: string): string {
  const rounded = Math.round(value)
  return `${count(rounded)} ${rounded === 1 ? one : many}`
}

export function spanOf(ms: number): string {
  const minutes = Math.max(1, Math.round(ms / 60_000))
  if (minutes < 60) return `${minutes} min`
  const hours = Math.round(ms / HOUR)
  if (hours < 48) return `${hours} h`
  return `${Math.round(ms / DAY)} d`
}

export function agoOf(at: number, now: number): string {
  return now - at < 60_000 ? 'just now' : `${spanOf(now - at)} ago`
}
