import { reactive } from 'vue'
import { journal, journalKey, activityAt } from '@/components/admin/approvals/decisionLog'
import { accountPath, type DemoAccount, type DemoLedgerEntry, type DemoWallet, type DemoWorld } from '@/adminDemo'

export type WalletState = DemoWallet['state']
export type WalletDirection = DemoWallet['direction']

export interface WalletRow {
  id: string
  wallet: DemoWallet
  account: DemoAccount
  address: string
  network: DemoWallet['network']
  direction: WalletDirection
  state: WalletState
  addedAt: number
  verifiedBy: string | null
  sharedWith: DemoAccount[]
  flagged: boolean
  usage: WalletUsage
}

export interface WalletUsage {
  count: number
  totalCents: number
  last: DemoLedgerEntry | null
}

export const flaggedWallets = reactive(new Set<string>())

export const STATE_TITLE: Record<WalletState, string> = {
  verified: 'Verified',
  pending: 'Waiting',
  rejected: 'Rejected',
}

export const DIRECTION_TITLE: Record<WalletDirection, string> = {
  in: 'Top-up source',
  out: 'Payout',
}

export const NETWORKS: DemoWallet['network'][] = ['USDT TRC20', 'USDT ERC20', 'BTC']

export function shortAddress(address: string): string {
  return address.length > 16 ? `${address.slice(0, 8)}…${address.slice(-6)}` : address
}

export function sharedAccounts(world: DemoWorld, account: DemoAccount, address: string): DemoAccount[] {
  return world.accounts.filter((other) => other.id !== account.id && other.wallets.some((item) => item.address === address))
}

const NO_USAGE: WalletUsage = { count: 0, totalCents: 0, last: null }

export function usageByWallet(world: DemoWorld): Map<string, WalletUsage> {
  const map = new Map<string, WalletUsage>()
  for (const entry of world.ledger) {
    if (!entry.walletId) continue
    const usage = map.get(entry.walletId) ?? { count: 0, totalCents: 0, last: null }
    usage.count += 1
    usage.totalCents += Math.abs(entry.amountCents)
    if (!usage.last || entry.at > usage.last.at) usage.last = entry
    map.set(entry.walletId, usage)
  }
  return map
}

export function walletRows(world: DemoWorld): WalletRow[] {
  const rows: WalletRow[] = []
  const usage = usageByWallet(world)
  for (const account of world.accounts) {
    for (const wallet of account.wallets) {
      rows.push({
        id: wallet.id,
        wallet,
        account,
        address: wallet.address,
        network: wallet.network,
        direction: wallet.direction,
        state: wallet.state,
        addedAt: wallet.addedAt,
        verifiedBy: wallet.verifiedBy,
        sharedWith: sharedAccounts(world, account, wallet.address),
        flagged: flaggedWallets.has(wallet.id),
        usage: usage.get(wallet.id) ?? NO_USAGE,
      })
    }
  }
  return rows.sort((left, right) => right.addedAt - left.addedAt)
}

export function accountTarget(account: DemoAccount): { kind: 'account', id: string, label: string, path: string } {
  return { kind: 'account', id: account.id, label: account.name, path: accountPath(account) }
}

export function waitText(ms: number): string {
  const minutes = Math.round(ms / 60_000)
  if (minutes < 1) return 'less than a minute'
  if (minutes < 60) return plural(minutes, 'minute', 'minutes')
  const hours = Math.round(minutes / 60)
  if (hours < 24) return plural(hours, 'hour', 'hours')
  const days = Math.round(hours / 24)
  return plural(days, 'day', 'days')
}

export function agoWords(ms: number): string {
  return ms < 60_000 ? 'just now' : `${waitText(ms)} ago`
}

export function plural(count: number, one: string, many: string): string {
  return `${count} ${count === 1 ? one : many}`
}

export interface WalletEvent {
  title: string
  at: number | null
  by: string | null
  tone: 'neutral' | 'good' | 'bad' | 'wait'
}

export function walletHistory(world: DemoWorld, row: WalletRow): WalletEvent[] {
  const events: WalletEvent[] = [{ title: 'Added by the company', at: row.addedAt, by: null, tone: 'neutral' }]
  if (row.state === 'pending') {
    events.push({ title: 'Waiting for a manager', at: null, by: null, tone: 'wait' })
    return events
  }
  const verified = row.state === 'verified'
  const entry = activityAt(world, row.account.id, verified ? 'Verified a payout wallet' : 'Rejected a payout wallet')
  const mine = journal.get(journalKey('wallet', row.id))
  events.push({
    title: verified ? 'Verified' : 'Rejected',
    at: mine?.at ?? (row.direction === 'out' ? entry?.at ?? null : null),
    by: row.verifiedBy ?? mine?.by ?? entry?.actor ?? null,
    tone: verified ? 'good' : 'bad',
  })
  return events
}
