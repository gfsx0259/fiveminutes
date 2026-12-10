import { computed, ref, type ComputedRef, type Ref } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import type { DemoActivity } from '@/adminDemo'
import { attentionOf, type AttentionItem, type Severity } from '@/components/admin/dashboard/attention'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useFundsDeskStore } from '@/stores/fundsDesk'

export interface BellItem {
  id: string
  severity: Severity
  icon: string
  title: string
  text: string
  to: RouteLocationRaw
  action: string
}

const RECENT_ACTIVITY = 5
const readIds = ref(new Set<string>())

function textOf(item: AttentionItem): string {
  const names = item.entries.map((entry) => entry.label).join(', ')
  return item.more > 0 ? `${names} and ${item.more} more` : names || item.note
}

export function useAdminBell(enabled: ComputedRef<boolean>): {
  items: ComputedRef<BellItem[]>
  recent: ComputedRef<DemoActivity[]>
  unread: ComputedRef<number>
  read: Ref<Set<string>>
  markRead: () => void
} {
  const items = computed((): BellItem[] => {
    if (!enabled.value) return []
    const demo = useAdminDemoStore()
    const pending = useFundsDeskStore().pending
    return attentionOf(demo.world, pending, Date.now()).map((item) => ({
      id: `${item.key}:${item.title}`,
      severity: item.severity,
      icon: item.icon,
      title: item.title,
      text: textOf(item),
      to: item.action.to,
      action: item.action.label,
    }))
  })
  const recent = computed(() => (enabled.value ? useAdminDemoStore().world.activity.slice(0, RECENT_ACTIVITY) : []))
  const unread = computed(() => items.value.filter((item) => item.severity !== 'info' && !readIds.value.has(item.id)).length)

  function markRead(): void {
    readIds.value = new Set([...readIds.value, ...items.value.map((item) => item.id)])
  }

  return { items, recent, unread, read: readIds, markRead }
}
