import { DAY, type DeskManager, type DeskTask, type DeskWorld, type TaskKind } from '@/desk'

const MINUTE = 60_000
const HOUR = 60 * MINUTE

export const KIND_ICON: Record<TaskKind, string> = {
  crm_failing: 'mdi-lan-disconnect',
  low_balance: 'mdi-wallet-outline',
  funds_request: 'mdi-cash-clock',
  cap_request: 'mdi-speedometer',
  wallet_request: 'mdi-wallet-plus-outline',
  overlap: 'mdi-link-variant-plus',
  silent: 'mdi-account-clock-outline',
  stuck_stage: 'mdi-timer-sand',
  failed_messages: 'mdi-alert-decagram-outline',
}

export const KIND_TITLE: Record<TaskKind, string> = {
  crm_failing: 'Failing CRM',
  low_balance: 'Low balance',
  funds_request: 'Money request',
  cap_request: 'Cap request',
  wallet_request: 'Payout wallet',
  overlap: 'Company overlap',
  silent: 'Stopped company',
  stuck_stage: 'Stuck stage',
  failed_messages: 'Set aside messages',
}

export function waitText(ms: number): string {
  if (ms < HOUR) return `${Math.max(1, Math.floor(ms / MINUTE))} min`
  if (ms < 2 * DAY) return `${Math.floor(ms / HOUR)} h`
  return `${Math.floor(ms / DAY)} d`
}

export function isLate(task: DeskTask, now: number): boolean {
  return task.status === 'new' && now - task.createdAt > (task.severity === 'danger' ? 30 * MINUTE : 4 * HOUR)
}

export function byUrgency(left: DeskTask, right: DeskTask): number {
  return Number(right.severity === 'danger') - Number(left.severity === 'danger') || left.createdAt - right.createdAt
}

export function openTasks(world: DeskWorld): DeskTask[] {
  return world.tasks.filter((task) => task.status !== 'done')
}

export function ableManagers(world: DeskWorld, task: DeskTask): DeskManager[] {
  return world.managers
    .filter((manager) => manager.status !== 'invited' && manager.roles.includes(task.role) && manager.email !== task.assignee)
    .sort((left, right) => Number(right.online) - Number(left.online) || left.name.localeCompare(right.name))
}

export function managerOf(world: DeskWorld, email: string): DeskManager | null {
  return world.managers.find((manager) => manager.email === email) ?? null
}
