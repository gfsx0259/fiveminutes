import { stamp } from '@/dates'
import { dollars } from '@/money'

export const BALANCE_PATH = '/balance'
export const BALANCES_PATH = '/balances'

export type FundsKind = 'deposit' | 'withdrawal'
export type FundsStatus = 'pending' | 'completed' | 'rejected' | 'cancelled'
export type FundsAction = 'deposit' | 'withdraw'

export interface FundsMethod {
  id: string
  label: string
  depositDetails: string | null
}

export interface FundsAccountRef {
  id: string
  email: string
  role: string
}

export interface FundsRequest {
  id: string
  kind: FundsKind
  status: FundsStatus
  method: string
  methodLabel: string
  amountCents: number
  settledCents: number | null
  reference: string | null
  destination: string | null
  sender: string | null
  comment: string | null
  payoutReference: string | null
  note: string | null
  requestedBy: string
  resolvedBy: string | null
  createdAt: string
  resolvedAt: string | null
  walletId: string | null
  walletState: 'pending' | 'verified' | 'rejected' | null
  walletSuspicious: boolean
  account?: FundsAccountRef
}

export interface FundsTotals {
  pendingDepositCents: number
  heldCents: number
}

export interface FundsOverview extends FundsTotals {
  balanceCents: number
  reservedCents: number
  takesDeposits: boolean
  canManage: boolean
  methods: FundsMethod[]
  requests: FundsRequest[]
}

export interface FundsAccount extends FundsTotals {
  id: string
  email: string
  role: string
  balanceCents: number
}

export interface FundsDesk {
  accounts: FundsAccount[]
  requests: FundsRequest[]
  methods: FundsMethod[]
}

export const MIN_AMOUNT = 1
export const MAX_AMOUNT = 1_000_000

export function fundsRoute(action: FundsAction): { path: string, query: { action: FundsAction } } {
  return { path: BALANCE_PATH, query: { action } }
}

export function kindLabel(kind: FundsKind): string {
  return kind === 'deposit' ? 'Top-up' : 'Withdrawal'
}

export function kindIcon(kind: FundsKind): string {
  return kind === 'deposit' ? 'mdi-arrow-bottom-left' : 'mdi-arrow-top-right'
}

export function statusLabel(request: FundsRequest): string {
  switch (request.status) {
    case 'pending':
      return request.kind === 'deposit' ? 'In review' : 'Held'
    case 'completed':
      return request.kind === 'deposit' ? 'Credited' : 'Paid'
    case 'rejected':
      return 'Rejected'
    default:
      return 'Cancelled'
  }
}

export function amountNote(request: FundsRequest): string {
  if (request.settledCents === null || request.settledCents === request.amountCents) return ''
  return `${money(request.settledCents)} credited of ${money(request.amountCents)} sent`
}

export function money(cents: number): string {
  return dollars(cents / 100)
}

export function centsOf(text: string): number | null {
  const value = Number(text.replace(/[\s,$]/g, ''))
  if (!Number.isFinite(value) || value < MIN_AMOUNT || value > MAX_AMOUNT) return null
  return Math.round(value * 100)
}

export function dateTime(iso: string | null): string {
  return stamp(iso)
}

export function destinationLabel(method: string): string {
  return method === 'wire' ? 'Bank details' : 'Wallet address'
}

export function walletNote(request: FundsRequest): string {
  if (request.kind !== 'withdrawal' || request.status !== 'pending') return ''
  if (request.walletState === 'pending') return 'New payout address: a manager checks it first'
  if (request.walletState === 'rejected') return 'This payout address was rejected'
  return ''
}

export function isCrypto(method: string): boolean {
  return method.startsWith('usdt')
}

export function methodCurrency(method: string): string {
  return isCrypto(method) ? 'USDT' : 'USD'
}

export function referenceLabel(method: string): string {
  return isCrypto(method) ? 'Transaction hash' : 'Payment reference'
}

export function referencePlaceholder(method: string): string {
  if (method === 'usdt_erc20') return 'e.g. 0x8f3e…d91a'
  if (method === 'usdt_trc20') return 'e.g. 8f3e…d91a'
  return 'Bank reference of the transfer'
}

export function monthLabel(now = new Date()): string {
  return now.toLocaleString('en-GB', { month: 'short', year: 'numeric' })
}


export function matchesSearch(request: FundsRequest, query: string): boolean {
  const needle = query.trim().toLowerCase()
  if (needle === '') return true
  return [
    request.methodLabel,
    request.reference,
    request.destination,
    request.payoutReference,
    request.comment,
    request.note,
    request.requestedBy,
    kindLabel(request.kind),
    statusLabel(request),
    money(request.settledCents ?? request.amountCents),
  ].some((value) => value?.toLowerCase().includes(needle))
}
