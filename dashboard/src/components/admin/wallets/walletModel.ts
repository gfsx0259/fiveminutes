import { reactive } from 'vue'
import { accountPath, type DemoAccount, type DemoWallet, type DemoWorld } from '@/adminDemo'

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

export function walletRows(world: DemoWorld): WalletRow[] {
  const rows: WalletRow[] = []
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
      })
    }
  }
  return rows.sort((left, right) => right.addedAt - left.addedAt)
}

export function accountTarget(account: DemoAccount): { kind: 'account', id: string, label: string, path: string } {
  return { kind: 'account', id: account.id, label: account.name, path: accountPath(account) }
}

export function waitText(ms: number): string {
  const minutes = Math.max(1, Math.round(ms / 60_000))
  if (minutes < 60) return `${minutes} min`
  const hours = Math.round(minutes / 60)
  if (hours < 48) return `${hours} h`
  return `${Math.round(hours / 24)} d`
}

export function plural(count: number, one: string, many: string): string {
  return `${count} ${count === 1 ? one : many}`
}
