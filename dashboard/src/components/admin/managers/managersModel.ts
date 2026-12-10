import { DAY, pendingApprovals, type DemoAccount, type DemoManager, type DemoWorld, type ManagerRole } from '@/adminDemo'
import { capRequests } from '@/components/admin/approvals/approvalsModel'
import { holdersOf, ROLES, type RoleInfo } from '@/components/admin/managers/roleModel'

export interface WorkItem {
  key: string
  text: string
  count: number
  to: string
  role: ManagerRole
}

export function initials(name: string): string {
  return name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('')
}

export function assignedTo(world: DemoWorld, manager: DemoManager): DemoAccount[] {
  return world.accounts.filter((account) => account.manager === manager.email)
}

export function stuckOf(world: DemoWorld, manager: DemoManager, now: number): DemoAccount[] {
  return assignedTo(world, manager).filter((account) => {
    const limit = world.pipelines[account.role].find((stage) => stage.id === account.stage)?.stallDays ?? 0
    return limit > 0 && account.status !== 'blocked' && now - account.stageSince > limit * DAY
  })
}

export function workOf(world: DemoWorld, manager: DemoManager, now: number): WorkItem[] {
  const items: WorkItem[] = []
  const email = encodeURIComponent(manager.email)
  const pending = pendingApprovals(world)
  if (manager.roles.includes('accounts')) {
    const mine = assignedTo(world, manager)
    const ids = new Set(mine.map((account) => account.id))
    items.push({ key: 'caps', text: 'cap requests of their companies', count: pending.caps.filter((cap) => ids.has(cap.accountId)).length, to: '/approvals?tab=caps', role: 'accounts' })
    items.push({ key: 'stuck', text: 'companies stuck in a stage', count: stuckOf(world, manager, now).length, to: `/pipeline?manager=${email}&stuck=1`, role: 'accounts' })
    items.push({ key: 'kyc', text: 'companies in KYC', count: world.prospects.filter((item) => item.manager === manager.email).length + mine.filter((account) => account.stage === 'kyc').length, to: `/pipeline?manager=${email}`, role: 'accounts' })
  }
  if (manager.roles.includes('money')) {
    items.push({ key: 'wallets', text: 'payout wallets to verify', count: pending.wallets.length, to: '/approvals?tab=wallets', role: 'money' })
  }
  if (manager.roles.includes('fraud')) {
    items.push({ key: 'risky', text: 'high-risk cap requests', count: capRequests(world, now).filter((item) => item.risk.level === 'high').length, to: '/approvals?tab=caps', role: 'fraud' })
    items.push({ key: 'checks', text: 'company checks open', count: pending.checks.length, to: '/approvals?tab=checks', role: 'fraud' })
  }
  return items.filter((item) => item.count > 0)
}

export interface RoleCoverage {
  role: RoleInfo
  holders: DemoManager[]
  impact: string
  to: string
}

export function impactOf(world: DemoWorld, role: ManagerRole): { text: string, to: string } {
  const pending = pendingApprovals(world)
  const count = (value: number, one: string, many: string): string => (value ? `${value} ${value === 1 ? one : many} will wait` : `new ${many} will wait`)
  if (role === 'fraud') return { text: count(pending.checks.length, 'check', 'checks'), to: '/approvals?tab=checks' }
  if (role === 'money') return { text: count(pending.wallets.length, 'payout wallet', 'payout wallets'), to: '/approvals?tab=wallets' }
  if (role === 'accounts') return { text: 'new companies will have no affiliate manager', to: '/companies' }
  return { text: 'nobody owns presets, prices and declared CR', to: '/presets' }
}

export function coverageOf(world: DemoWorld): RoleCoverage[] {
  return ROLES.map((role) => {
    const impact = impactOf(world, role.value)
    return { role, holders: holdersOf(world, [role.value]), impact: impact.text, to: impact.to }
  })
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
