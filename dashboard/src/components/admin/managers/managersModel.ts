import { DAY, type DemoAccount, type DemoManager, type DemoWorld, type ManagerRole } from '@/adminDemo'
import { capRequests, checkPairs } from '@/components/admin/approvals/approvalsModel'
import { walletRows } from '@/components/admin/wallets/walletModel'

export interface RoleInfo {
  value: ManagerRole
  title: string
  icon: string
  text: string
}

export interface WorkItem {
  key: string
  text: string
  count: number
  to: string
  role: ManagerRole
}

export const ROLES: RoleInfo[] = [
  { value: 'accounts', title: 'Accounts', icon: 'mdi-account-tie-outline', text: 'Affiliate manager: onboards companies, talks to them and brings back those who stopped.' },
  { value: 'money', title: 'Money', icon: 'mdi-cash-multiple', text: 'Handles top-ups and withdrawals and verifies new payout wallets.' },
  { value: 'fraud', title: 'Fraud', icon: 'mdi-shield-search', text: 'Reviews risky cap requests and companies that share wallets, IPs or Telegram.' },
  { value: 'presets', title: 'Presets', icon: 'mdi-tune-variant', text: 'Owns the catalog: presets, prices and declared conversion rates.' },
]

export function roleInfo(role: ManagerRole): RoleInfo {
  return ROLES.find((item) => item.value === role) ?? ROLES[0]
}

export function initials(name: string): string {
  return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('')
}

export function assignedTo(world: DemoWorld, manager: DemoManager): DemoAccount[] {
  return world.accounts.filter((account) => account.manager === manager.email)
}

export function stalledOf(world: DemoWorld, manager: DemoManager): DemoAccount[] {
  return assignedTo(world, manager).filter((account) => account.stage === 'stalled' && account.status !== 'blocked')
}

export function workOf(world: DemoWorld, manager: DemoManager, now: number): WorkItem[] {
  const items: WorkItem[] = []
  if (manager.roles.includes('accounts')) {
    const mine = assignedTo(world, manager)
    const caps = capRequests(world, now).filter((item) => item.account.manager === manager.email).length
    const stalled = stalledOf(world, manager).length
    const kyc = world.prospects.filter((item) => item.manager === manager.email).length
    items.push({ key: 'caps', text: 'cap requests of their companies', count: caps, to: '/approvals', role: 'accounts' })
    items.push({ key: 'stalled', text: 'stalled companies to win back', count: stalled, to: '/pipeline', role: 'accounts' })
    items.push({ key: 'kyc', text: 'companies in KYC', count: kyc + mine.filter((account) => account.stage === 'kyc').length, to: '/pipeline', role: 'accounts' })
  }
  if (manager.roles.includes('money')) {
    items.push({ key: 'wallets', text: 'payout wallets to verify', count: walletRows(world).filter((row) => row.direction === 'out' && row.state === 'pending').length, to: '/approvals?tab=wallets', role: 'money' })
  }
  if (manager.roles.includes('fraud')) {
    items.push({ key: 'risky', text: 'high-risk cap requests', count: capRequests(world, now).filter((item) => item.risk.level === 'high').length, to: '/approvals', role: 'fraud' })
    items.push({ key: 'checks', text: 'company checks open', count: checkPairs(world, now).filter((pair) => !pair.checked).length, to: '/approvals?tab=checks', role: 'fraud' })
  }
  return items.filter((item) => item.count > 0)
}

export function lastActionOf(world: DemoWorld, manager: DemoManager): { at: number, text: string } | null {
  const entry = world.activity.find((item) => item.actor === manager.email)
  return entry ? { at: entry.at, text: entry.text } : null
}

export function agoText(at: number, now: number): string {
  const days = Math.floor((now - at) / DAY)
  if (days >= 1) return `${days} d ago`
  const hours = Math.floor((now - at) / 3_600_000)
  return hours >= 1 ? `${hours} h ago` : 'just now'
}

export function validEmail(value: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
}
