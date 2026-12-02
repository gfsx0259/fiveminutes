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
  comment: string | null
  payoutReference: string | null
  note: string | null
  requestedBy: string
  resolvedBy: string | null
  createdAt: string
  resolvedAt: string | null
  account?: FundsAccountRef
}

export interface FundsTotals {
  pendingDepositCents: number
  heldCents: number
}

export interface FundsOverview extends FundsTotals {
  balanceCents: number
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
  if (!iso) return '—'
  return new Date(iso).toLocaleString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
}

export function destinationLabel(method: string): string {
  return method === 'wire' ? 'Bank details' : 'Wallet address'
}
