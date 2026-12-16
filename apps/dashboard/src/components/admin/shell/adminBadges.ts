import { computed, type ComputedRef } from 'vue'
import { pendingApprovals, type DeskWorld } from '@/desk'
import { openTasks } from '@/components/admin/tasks/taskModel'
import { daysIn } from '@/components/admin/pipeline/pipelineModel'
import { useDeskStore } from '@/stores/desk'

export type BadgeTone = 'warning' | 'danger'

export interface NavBadge {
  count: number
  tone: BadgeTone
  label: string
}

export function stuckCompanies(world: DeskWorld, now: number): number {
  const over = (role: 'partner' | 'buyer', stage: string, since: number): boolean => {
    const found = world.pipelines[role].find((item) => item.id === stage)
    return Boolean(found && found.stallDays > 0 && daysIn(since, now) > found.stallDays)
  }
  const accounts = world.accounts.filter((account) => over(account.role, account.stage, account.stageSince || account.createdAt))
  const prospects = world.prospects.filter((prospect) => over(prospect.role, prospect.stage, prospect.stageSince))
  return accounts.length + prospects.length
}

export function failingCrmCount(world: DeskWorld): number {
  return world.accounts.filter((account) => account.role === 'partner' && account.crm?.state === 'failing').length
}

function plural(count: number, one: string, many: string): string {
  return `${count} ${count === 1 ? one : many}`
}

export function useAdminBadges(enabled: ComputedRef<boolean>): ComputedRef<Record<string, NavBadge>> {
  return computed(() => {
    if (!enabled.value) return {}
    const world = useDeskStore().world
    const badges: Record<string, NavBadge> = {}
    const tasks = openTasks(world).filter((task) => task.mine)
    if (tasks.length > 0) badges['/tasks'] = { count: tasks.length, tone: tasks.some((task) => task.severity === 'danger') ? 'danger' : 'warning', label: `${plural(tasks.length, 'task', 'tasks')} on you` }
    const approvals = pendingApprovals(world).total
    if (approvals > 0) badges['/approvals'] = { count: approvals, tone: 'warning', label: `${plural(approvals, 'item', 'items')} waiting for a decision` }
    const stuck = stuckCompanies(world, Date.now())
    if (stuck > 0) badges['/pipeline'] = { count: stuck, tone: 'warning', label: `${plural(stuck, 'company is', 'companies are')} over the stage limit` }
    const failing = failingCrmCount(world)
    if (failing > 0) badges['/deliveries'] = { count: failing, tone: 'danger', label: `${plural(failing, 'partner CRM', 'partner CRMs')} failing` }
    return badges
  })
}
