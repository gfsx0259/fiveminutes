import { computed, ref, type ComputedRef, type Ref } from 'vue'
import type { DeskActivity } from '@/desk'
import { byUrgency, isLate, KIND_ICON, managerOf, openTasks } from '@/components/admin/tasks/taskModel'
import { useDeskStore } from '@/stores/desk'

export interface BellItem {
  id: string
  severity: 'danger' | 'warning'
  icon: string
  title: string
  text: string
  to: string
  action: string
}

const SHOWN = 6
const RECENT_ACTIVITY = 5
const readIds = ref(new Set<string>())

export function useAdminBell(enabled: ComputedRef<boolean>): {
  items: ComputedRef<BellItem[]>
  recent: ComputedRef<DeskActivity[]>
  unread: ComputedRef<number>
  read: Ref<Set<string>>
  markRead: () => void
} {
  const waiting = computed(() => {
    if (!enabled.value) return []
    const world = useDeskStore().world
    return openTasks(world)
      .filter((task) => task.status === 'new' && (task.mine || isLate(task, world.now)))
      .sort((left, right) => Number(right.mine) - Number(left.mine) || byUrgency(left, right))
  })
  const items = computed((): BellItem[] => waiting.value.slice(0, SHOWN).map((task) => ({
    id: `${task.id}:${task.assignedAt}`,
    severity: task.severity,
    icon: KIND_ICON[task.kind],
    title: task.title,
    text: [task.accountLabel, task.detail].filter(Boolean).join(' · '),
    to: task.mine ? '/tasks?scope=mine' : '/tasks?scope=team',
    action: task.mine ? 'Take the task' : `${managerOf(useDeskStore().world, task.assignee)?.name ?? 'Nobody'} has not taken it`,
  })))
  const recent = computed(() => (enabled.value ? useDeskStore().world.activity.slice(0, RECENT_ACTIVITY) : []))
  const unread = computed(() => waiting.value.filter((task) => !readIds.value.has(`${task.id}:${task.assignedAt}`)).length)

  function markRead(): void {
    readIds.value = new Set([...readIds.value, ...waiting.value.map((task) => `${task.id}:${task.assignedAt}`)])
  }

  return { items, recent, unread, read: readIds, markRead }
}
