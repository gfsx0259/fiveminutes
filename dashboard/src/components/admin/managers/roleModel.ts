import type { DemoManager, DemoWorld, ManagerRole } from '@/adminDemo'

export interface RoleInfo {
  value: ManagerRole
  title: string
  icon: string
  text: string
}

export type ApprovalKind = 'caps' | 'wallets' | 'checks'

export const ROLES: RoleInfo[] = [
  { value: 'accounts', title: 'Accounts', icon: 'mdi-account-tie-outline', text: 'Affiliate manager: onboards companies, talks to them and brings back those who stopped.' },
  { value: 'money', title: 'Money', icon: 'mdi-cash-multiple', text: 'Handles top-ups and withdrawals and verifies new payout wallets.' },
  { value: 'fraud', title: 'Fraud', icon: 'mdi-shield-search', text: 'Reviews risky cap requests and companies that share wallets, IPs or Telegram.' },
  { value: 'presets', title: 'Presets', icon: 'mdi-tune-variant', text: 'Owns the catalog: presets, prices and declared conversion rates.' },
]

export const DECIDERS: Record<ApprovalKind, ManagerRole[]> = {
  caps: ['accounts', 'fraud'],
  wallets: ['money'],
  checks: ['fraud'],
}

export function roleInfo(role: ManagerRole): RoleInfo {
  return ROLES.find((item) => item.value === role) ?? ROLES[0]
}

export function rolesText(roles: ManagerRole[]): string {
  const titles = roles.map((role) => roleInfo(role).title)
  return titles.length > 1 ? `${titles.slice(0, -1).join(', ')} or ${titles[titles.length - 1]}` : titles[0] ?? ''
}

export function holdersOf(world: DemoWorld, roles: ManagerRole[]): DemoManager[] {
  return world.managers.filter((manager) => manager.roles.some((role) => roles.includes(role)))
}

export function responsibles(world: DemoWorld, kind: ApprovalKind, ownerEmail = ''): DemoManager[] {
  const holders = holdersOf(world, DECIDERS[kind])
  return [...holders].sort((left, right) => Number(right.email === ownerEmail) - Number(left.email === ownerEmail))
}

export function lastHolder(world: DemoWorld, manager: DemoManager, role: ManagerRole): boolean {
  return manager.roles.includes(role) && world.managers.filter((item) => item.roles.includes(role)).length === 1
}
