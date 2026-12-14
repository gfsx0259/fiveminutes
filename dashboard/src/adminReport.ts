import { api } from '@/api'
import { supplyTotalsOf } from '@/supply'
import type { CabinetLead } from '@/stores/leads'

export type ReportGroup = 'country' | 'company' | 'vertical' | 'source' | 'model'
export type ReportSide = 'partner' | 'buyer'

export interface ReportRow {
  key: string
  label: string
  leads: number
  sold: number
  approved: number
  rejected: number
  waiting: number
  spendCents: number
  earnedCents: number
  feeCents: number
  waitingCents: number
}

export interface ReportLine {
  key: string
  label: string
  leads: number
  sold: number
  approved: number
  rejected: number
  waiting: number
  decided: number
  cr: number
  moneyCents: number
  feeCents: number
  waitingCents: number
  previousLeads: number
  previousMoneyCents: number
  previousFeeCents: number
}

export const REPORT_GROUPS: { value: ReportGroup, title: string }[] = [
  { value: 'country', title: 'Country' },
  { value: 'company', title: 'Company' },
  { value: 'vertical', title: 'Vertical' },
  { value: 'source', title: 'Source' },
  { value: 'model', title: 'Model' },
]

export const AFFILIATE_GROUPS = REPORT_GROUPS.filter((group) => group.value !== 'company' && group.value !== 'model')

export async function fetchReport(group: ReportGroup, side: ReportSide, from: number, to: number): Promise<ReportRow[]> {
  const query = new URLSearchParams({ group, role: side, from: String(from), to: String(to), tz: Intl.DateTimeFormat().resolvedOptions().timeZone })
  const response = await api(`/admin/report?${query.toString()}`)
  const body = await response.json().catch(() => ({})) as { rows?: Partial<ReportRow>[], error?: string }
  if (!response.ok) {
    throw new Error(body.error ?? `Failed to load the report: ${response.status}`)
  }
  return (body.rows ?? []).map((row) => ({
    key: row.key ?? '',
    label: row.label ?? row.key ?? '',
    leads: row.leads ?? 0,
    sold: row.sold ?? 0,
    approved: row.approved ?? 0,
    rejected: row.rejected ?? 0,
    waiting: row.waiting ?? 0,
    spendCents: row.spendCents ?? 0,
    earnedCents: row.earnedCents ?? 0,
    feeCents: row.feeCents ?? 0,
    waitingCents: 0,
  }))
}

export function affiliateRows(leads: CabinetLead[], group: ReportGroup, markup: number): ReportRow[] {
  const grouped = new Map<string, CabinetLead[]>()
  for (const lead of leads) {
    const key = keyOf(lead, group)
    grouped.set(key, [...(grouped.get(key) ?? []), lead])
  }
  return [...grouped].map(([key, list]) => {
    const supply = supplyTotalsOf(list, markup)
    return {
      key,
      label: key === '' ? 'Unknown' : key,
      leads: supply.leads,
      sold: supply.sold,
      approved: supply.approved,
      rejected: supply.rejected,
      waiting: supply.waiting,
      spendCents: 0,
      earnedCents: supply.earnedCents,
      feeCents: 0,
      waitingCents: supply.waitingCents,
    }
  })
}

function keyOf(lead: CabinetLead, group: ReportGroup): string {
  if (group === 'country') return (lead.country || '').toUpperCase()
  if (group === 'vertical') return (lead.vertical || '').toLowerCase()
  return (lead.trafficSource || '').toLowerCase()
}

function moneyOf(row: ReportRow, side: ReportSide): number {
  return side === 'partner' ? row.spendCents : row.earnedCents
}

export function reportLines(current: ReportRow[], previous: ReportRow[], side: ReportSide): ReportLine[] {
  const before = new Map(previous.map((row) => [row.key, row]))
  return current
    .map((row): ReportLine => {
      const decided = row.approved + row.rejected + row.waiting
      const old = before.get(row.key)
      return {
        key: row.key,
        label: row.label,
        leads: row.leads,
        sold: row.sold,
        approved: row.approved,
        rejected: row.rejected,
        waiting: row.waiting,
        decided,
        cr: decided ? row.approved / decided : 0,
        moneyCents: moneyOf(row, side),
        feeCents: row.feeCents,
        waitingCents: row.waitingCents,
        previousLeads: old?.leads ?? 0,
        previousMoneyCents: old ? moneyOf(old, side) : 0,
        previousFeeCents: old?.feeCents ?? 0,
      }
    })
    .sort((left, right) => right.leads - left.leads || right.moneyCents - left.moneyCents)
}

export function totalOf(rows: ReportRow[]): ReportRow {
  const sum: ReportRow = { key: '', label: '', leads: 0, sold: 0, approved: 0, rejected: 0, waiting: 0, spendCents: 0, earnedCents: 0, feeCents: 0, waitingCents: 0 }
  for (const row of rows) {
    sum.leads += row.leads
    sum.sold += row.sold
    sum.approved += row.approved
    sum.rejected += row.rejected
    sum.waiting += row.waiting
    sum.spendCents += row.spendCents
    sum.earnedCents += row.earnedCents
    sum.feeCents += row.feeCents
    sum.waitingCents += row.waitingCents
  }
  return sum
}
