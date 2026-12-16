import type { AccountRole, DeskAccount, DeskLedgerEntry, DeskWallet, LedgerType } from '@/desk'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { SUCCESS_STRONG, YELLOW_STRONG } from '@/palette'
import { HOUR, startOfDay, timeOf, type Bucket } from '@/purchases'
import { shortAddress } from '@/components/admin/wallets/walletModel'

export type LedgerFilterType = LedgerType | 'fee'
export type LedgerView = 'entry' | 'hour' | 'day'

export interface LedgerTypeView {
  value: LedgerType
  label: string
  plural: string
  icon: string
  color: string
  note: string
}

export const LEDGER_TYPES: LedgerTypeView[] = [
  { value: 'charge', label: 'Lead charge', plural: 'Partner charges', icon: 'mdi-cart-arrow-down', color: '#5b45e8', note: 'CPL leads on delivery, CPA leads when sold. A partner discount, if any, comes off the catalog price first' },
  { value: 'buyer_credit', label: 'Lead payout', plural: 'Paid to affiliates', icon: 'mdi-cash-plus', color: '#4f8fe8', note: 'Affiliates get what the partner paid, minus the platform fee, for delivered CPL and approved CPA leads' },
  { value: 'deposit', label: 'Top-up', plural: 'Top-ups', icon: 'mdi-arrow-bottom-left', color: SUCCESS_STRONG, note: 'Money credited after a top-up request was checked' },
  { value: 'withdrawal', label: 'Withdrawal', plural: 'Withdrawals', icon: 'mdi-arrow-top-right', color: '#e0607e', note: 'Money paid out of an account' },
  { value: 'withdrawal_return', label: 'Withdrawal returned', plural: 'Returned withdrawals', icon: 'mdi-arrow-u-down-left', color: '#e0607e', note: 'A withdrawal was rejected or cancelled and the held money went back' },
  { value: 'adjustment', label: 'Adjustment', plural: 'Adjustments', icon: 'mdi-plus-minus-variant', color: YELLOW_STRONG, note: 'Balance changed by hand by an admin, always with a reason' },
]

export const FEE_COLOR = '#1fb58f'

export function ledgerTypeView(type: LedgerType): LedgerTypeView {
  return LEDGER_TYPES.find((item) => item.value === type) ?? LEDGER_TYPES[0]!
}

export function isLedgerFilterType(value: unknown): value is LedgerFilterType {
  return value === 'fee' || LEDGER_TYPES.some((item) => item.value === value)
}

export interface LedgerGroup {
  from: number
  to: number
  count: number
  accounts: number
  accountId: string | null
}

export interface LedgerRow {
  id: string
  at: number
  accountId: string
  accountName: string
  accountEmail: string
  role: AccountRole | null
  type: LedgerType
  amountCents: number
  feeCents: number
  catalogCents: number
  discountCents: number
  leads: number
  reference: string
  note: string
  by: string
  balanceAfterCents: number
  fresh: boolean
  walletId: string | null
  wallet: DeskWallet | null
  group: LedgerGroup | null
}

export interface LedgerWindow {
  from: number
  to: number
}

export interface LedgerFilter {
  type: LedgerFilterType | ''
  side: AccountRole | ''
  account: string
  wallet: string
  search: string
  window: LedgerWindow | null
}

export function ledgerRowsOf(entries: DeskLedgerEntry[], accounts: Map<string, DeskAccount>, freshAfter: number): LedgerRow[] {
  return entries.map((entry) => {
    const account = accounts.get(entry.accountId)
    return {
      id: entry.id,
      at: entry.at,
      accountId: entry.accountId,
      accountName: account?.name ?? '',
      accountEmail: account?.email ?? '',
      role: account?.role ?? null,
      type: entry.type,
      amountCents: entry.amountCents,
      feeCents: entry.feeCents,
      catalogCents: entry.catalogCents ?? 0,
      discountCents: entry.discountCents ?? 0,
      leads: entry.leads,
      reference: entry.reference,
      note: entry.note,
      by: entry.by,
      balanceAfterCents: entry.balanceAfterCents,
      fresh: entry.at > freshAfter,
      walletId: entry.walletId ?? null,
      wallet: entry.walletId ? account?.wallets.find((item) => item.id === entry.walletId) ?? null : null,
      group: null,
    }
  })
}

export function scopeRole(filter: Pick<LedgerFilter, 'side' | 'account'>, accounts: Map<string, DeskAccount>): AccountRole | '' {
  if (filter.account) return accounts.get(filter.account)?.role ?? ''
  return filter.side
}

export function feeSourceOf(scope: AccountRole | ''): LedgerType {
  return scope === 'partner' ? 'charge' : 'buyer_credit'
}

export function inScope(row: LedgerRow, filter: LedgerFilter): boolean {
  if (filter.account && row.accountId !== filter.account) return false
  if (filter.wallet && row.walletId !== filter.wallet) return false
  if (filter.side && row.role !== filter.side) return false
  if (filter.window && (row.at < filter.window.from || row.at >= filter.window.to)) return false
  const search = filter.search.trim().toLowerCase()
  if (search) {
    const haystack = [row.reference, row.note, row.by, row.accountName, row.accountEmail, row.id, row.wallet?.address ?? '', ledgerTypeView(row.type).label].join(' ').toLowerCase()
    if (!haystack.includes(search)) return false
  }
  return true
}

export function ofType(row: LedgerRow, type: LedgerFilterType | '', feeSource: LedgerType): boolean {
  if (!type) return true
  if (type === 'fee') return row.type === feeSource && row.feeCents > 0
  return row.type === type
}

export interface LedgerLine {
  cents: number
  count: number
  leads: number
  accounts: number
}

export interface LedgerTotals {
  charge: LedgerLine
  buyer_credit: LedgerLine
  deposit: LedgerLine
  withdrawal: LedgerLine
  withdrawal_return: LedgerLine
  adjustment: LedgerLine & { added: number, subtracted: number }
  feeCents: number
  feeBaseCents: number
}

function emptyLine(): LedgerLine {
  return { cents: 0, count: 0, leads: 0, accounts: 0 }
}

export function totalsOf(rows: LedgerRow[], feeSource: LedgerType): LedgerTotals {
  const totals: LedgerTotals = {
    charge: emptyLine(),
    buyer_credit: emptyLine(),
    deposit: emptyLine(),
    withdrawal: emptyLine(),
    withdrawal_return: emptyLine(),
    adjustment: { ...emptyLine(), added: 0, subtracted: 0 },
    feeCents: 0,
    feeBaseCents: 0,
  }
  const seen = new Map<LedgerType, Set<string>>()
  for (const row of rows) {
    const line = totals[row.type]
    line.cents += row.type === 'adjustment' ? row.amountCents : Math.abs(row.amountCents)
    line.count += 1
    line.leads += row.leads
    const ids = seen.get(row.type) ?? new Set<string>()
    ids.add(row.accountId)
    seen.set(row.type, ids)
    if (row.type === 'adjustment') {
      if (row.amountCents > 0) totals.adjustment.added += 1
      else totals.adjustment.subtracted += 1
    }
    if (row.type === feeSource) totals.feeCents += row.feeCents
  }
  for (const [type, ids] of seen) totals[type].accounts = ids.size
  totals.feeBaseCents = feeSource === 'charge' ? totals.charge.cents : totals.buyer_credit.cents + totals.feeCents
  return totals
}

export function groupRows(rows: LedgerRow[], view: LedgerView): LedgerRow[] {
  if (view === 'entry') return rows
  const grouped: LedgerRow[] = []
  const groups = new Map<string, { row: LedgerRow, first: LedgerRow, ids: Set<string> }>()
  for (const row of rows) {
    if (row.type !== 'charge' && row.type !== 'buyer_credit') {
      grouped.push(row)
      continue
    }
    const from = view === 'hour' ? Math.floor(row.at / HOUR) * HOUR : startOfDay(row.at)
    const to = view === 'hour' ? from + HOUR : startOfDay(from + 26 * HOUR)
    const key = `${row.type}-${from}`
    const found = groups.get(key)
    if (!found) {
      const group: LedgerRow = {
        ...row,
        id: `group-${key}`,
        reference: '',
        note: '',
        fresh: false,
        balanceAfterCents: 0,
        group: { from, to, count: 1, accounts: 1, accountId: row.accountId },
      }
      groups.set(key, { row: group, first: row, ids: new Set([row.accountId]) })
      grouped.push(group)
      continue
    }
    const group = found.row.group!
    found.ids.add(row.accountId)
    group.count += 1
    group.accounts = found.ids.size
    group.accountId = found.ids.size === 1 ? row.accountId : null
    found.row.amountCents += row.amountCents
    found.row.feeCents += row.feeCents
    found.row.catalogCents += row.catalogCents
    found.row.discountCents += row.discountCents
    found.row.leads += row.leads
  }
  const single = new Map([...groups.values()].filter((item) => item.row.group?.count === 1).map((item) => [item.row.id, item.first]))
  return grouped.map((row) => single.get(row.id) ?? row)
}

export interface LedgerBucket {
  bucket: Bucket
  charge: number
  buyer_credit: number
  deposit: number
  withdrawal: number
  adjustment: number
  fee: number
  balance: number | null
}

export function balanceBefore(rows: LedgerRow[], at: number): number {
  const latest = rows.find((row) => row.at < at)
  if (latest) return latest.balanceAfterCents
  const first = rows.at(-1)
  return first ? first.balanceAfterCents - first.amountCents : 0
}

export function bucketsOfRows(rows: LedgerRow[], buckets: Bucket[], feeSource: LedgerType, accountRows: LedgerRow[] | null): LedgerBucket[] {
  return buckets.map((bucket) => {
    const item: LedgerBucket = { bucket, charge: 0, buyer_credit: 0, deposit: 0, withdrawal: 0, adjustment: 0, fee: 0, balance: accountRows ? balanceBefore(accountRows, bucket.to) : null }
    for (const row of rows) {
      if (row.at < bucket.from || row.at >= bucket.to) continue
      const cents = Math.abs(row.amountCents)
      if (row.type === 'withdrawal_return') item.withdrawal -= cents
      else if (row.type === 'adjustment') item.adjustment += row.amountCents
      else item[row.type] += cents
      if (row.type === feeSource) item.fee += row.feeCents
    }
    return item
  })
}

export function signedDollars(cents: number): string {
  const sign = cents > 0 ? '+' : cents < 0 ? '−' : ''
  return `${sign}${dollars(Math.abs(cents) / 100)}`
}

export function centsText(cents: number): string {
  return dollars(cents / 100)
}

export function countText(count: number, one: string, many: string): string {
  return `${count.toLocaleString('en-US')} ${count === 1 ? one : many}`
}

export function roleTitle(role: AccountRole | null): string {
  if (role === 'partner') return 'Partner'
  if (role === 'buyer') return 'Affiliate'
  return ''
}

export function windowTitle(window: LedgerWindow): string {
  const day = stamp(window.from).split(',')[0] ?? ''
  if (window.to - window.from <= HOUR) return `${day}, ${timeOf(window.from)}–${timeOf(window.to)}`
  return day
}

export function rowTime(row: LedgerRow): string {
  if (!row.group) return stamp(row.at)
  return windowTitle({ from: row.group.from, to: row.group.to })
}

export interface RowDetails {
  title: string
  text: string
  short: string
}

export function detailsOf(row: LedgerRow): RowDetails {
  const view = ledgerTypeView(row.type)
  if (row.group) {
    const who = row.group.accounts === 1 ? '' : `${countText(row.group.accounts, row.role === 'buyer' ? 'affiliate' : 'partner', row.role === 'buyer' ? 'affiliates' : 'partners')} · `
    const text = `${who}${countText(row.leads, 'lead', 'leads')}`
    return { title: `${view.plural} · ${countText(row.group.count, 'entry', 'entries')}`, text, short: text }
  }
  if (row.type === 'charge') return { title: view.label, text: countText(row.leads, 'lead delivered', 'leads delivered'), short: countText(row.leads, 'lead', 'leads') }
  if (row.type === 'buyer_credit') return { title: view.label, text: countText(row.leads, 'lead paid', 'leads paid'), short: countText(row.leads, 'lead', 'leads') }
  if (row.wallet && (row.type === 'deposit' || row.type === 'withdrawal')) return { title: view.label, text: row.note, short: row.note }
  const text = row.type === 'adjustment' ? [...new Set([row.note, row.reference].filter(Boolean))].join(' · ') : row.reference || row.note
  return { title: view.label, text, short: text }
}

export function byText(row: LedgerRow): string {
  return row.group || row.by === 'System' ? '' : `by ${row.by}`
}

export function exportCellOf(key: string, row: LedgerRow): string {
  switch (key) {
    case 'at': return stamp(row.at)
    case 'account': return row.accountName
    case 'role': return roleTitle(row.role)
    case 'type': return ledgerTypeView(row.type).label
    case 'details': return detailsOf(row).text
    case 'amountCents': return signedDollars(row.amountCents)
    case 'feeCents': return row.feeCents ? centsText(row.feeCents) : ''
    case 'balanceAfterCents': return centsText(row.balanceAfterCents)
    case 'by': return row.by
    case 'reference': return row.reference
    case 'note': return row.note
    case 'id': return row.id
    default: return ''
  }
}

export const EXPORT_COLUMNS = [
  { title: 'Time', key: 'at' },
  { title: 'Account', key: 'account' },
  { title: 'Role', key: 'role' },
  { title: 'Type', key: 'type' },
  { title: 'Details', key: 'details' },
  { title: 'Amount', key: 'amountCents' },
  { title: 'Platform fee', key: 'feeCents' },
  { title: 'Balance after', key: 'balanceAfterCents' },
  { title: 'By', key: 'by' },
  { title: 'Reference', key: 'reference' },
  { title: 'Note', key: 'note' },
  { title: 'Entry ID', key: 'id' },
]

export function walletTitle(wallet: DeskWallet): string {
  return `${shortAddress(wallet.address)} · ${wallet.network}`
}

export function unverifiedPayout(row: LedgerRow): boolean {
  return row.type === 'withdrawal' && row.wallet !== null && row.wallet.state !== 'verified'
}

export function walletLink(walletId: string): { path: string, query: { wallet: string } } {
  return { path: '/wallets', query: { wallet: walletId } }
}
