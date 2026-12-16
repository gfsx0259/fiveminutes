<template>
  <div class="rotation-panel">
    <StatGrid :count="5" :min="140" class="rotation-panel__figures">
      <StatCard
        icon="mdi-alert-circle-outline"
        label="Attention"
        hint="Under 1 hour to close and fill below 50%. Click to show only these orders."
        :value="loading ? '—' : String(redCount)"
        :note="loading ? 'loading' : 'closing soon · low fill'"
        tone="danger"
        :pressed="viewFilter === 'red'"
        :quiet="redCount === 0"
        :loading="loading"
        @click="toggleView('red')"
      />
      <StatCard
        icon="mdi-alert-outline"
        label="Watch"
        hint="Live under half full, or under 3 hours left below 70% fill."
        :value="loading ? '—' : String(yellowCount)"
        :note="loading ? 'loading' : 'needs a look'"
        tone="warning"
        :pressed="viewFilter === 'yellow'"
        :quiet="yellowCount === 0"
        :loading="loading"
        @click="toggleView('yellow')"
      />
      <StatCard
        icon="mdi-check-circle-outline"
        label="On track"
        hint="Fill at least 70%, or at least 8 hours left, or the window has not opened yet."
        :value="loading ? '—' : String(greenCount)"
        :note="loading ? 'loading' : 'healthy runway'"
        tone="success"
        :pressed="viewFilter === 'green'"
        :quiet="greenCount === 0"
        :loading="loading"
        @click="toggleView('green')"
      />
      <StatCard
        icon="mdi-broadcast"
        label="Live now"
        hint="Inside the call-center window right now. Click to show only live orders."
        :value="loading ? '—' : String(liveCount)"
        :note="waitCount ? `${waitCount} waiting` : 'in call-center window'"
        :tone="liveCount ? 'danger' : 'success'"
        :pressed="viewFilter === 'live'"
        :quiet="liveCount === 0"
        :loading="loading"
        @click="toggleView('live')"
      />
      <StatCard
        icon="mdi-chart-timeline-variant"
        label="Fill"
        :value="loading ? '—' : `${fillPct}%`"
        :note="loading ? 'loading' : `${orderCount} orders · ${fillSupplied}/${fillVolume}`"
        :tone="fillTone"
        :loading="loading"
      />
    </StatGrid>

    <UiTableCard title="Rotation" class="rotation-panel__card">
      <template #subtitle>
        <p class="rotation-panel__hint-line">
          Fill bars are lead pace. Offers cover % is on folders (grain), not on single orders. Click Attention, Watch, On track or Live now to filter.
        </p>
      </template>
      <template v-if="$slots.actions" #actions>
        <slot name="actions" />
      </template>

      <div class="rotation-panel__bar">
        <div class="rotation-panel__meta">
          <span v-if="axes.length" class="rotation-panel__axes">
            <span
              v-for="(axis, index) in axes"
              :key="axis"
              class="rotation-panel__axis"
            >
              <span class="rotation-panel__axis-step">{{ index + 1 }}</span>
              {{ rotationAxisLabel(axis) }}
            </span>
          </span>
        </div>
        <div class="rotation-panel__actions">
          <UiButton variant="ghost" icon="mdi-unfold-more-horizontal" :disabled="loading || visibleNodes.length === 0" @click="expandAll">
            Expand
          </UiButton>
          <UiButton variant="ghost" icon="mdi-unfold-less-horizontal" :disabled="loading || visibleNodes.length === 0" @click="collapseAll">
            Collapse
          </UiButton>
        </div>
      </div>

      <p v-if="loading" class="rotation-panel__status">Loading rotation…</p>
      <p v-else-if="error" class="rotation-panel__error">{{ error }}</p>
      <UiEmpty
        v-else-if="visibleNodes.length === 0"
        icon="mdi-file-tree-outline"
        title="Nothing in this view"
        :text="emptyHint"
      />
      <RotationBranch
        v-else
        :nodes="visibleNodes"
        :axes="axes"
        :expanded="expanded"
        @toggle="toggle"
        @changed="load()"
      />
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { api } from '@/api'
import RotationBranch from '@/components/RotationBranch.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import {
  orderHealth,
  rotationAxisLabel,
  rotationDeliveryChip,
  type OrderHealth,
  type RotationNode,
  type RotationOrder,
  type RotationPreset,
} from '@/rotation'
import { browserZone, dayIn, shiftDay } from '@/zonedPeriod'

export type RotationDayFilter = 'today' | 'tomorrow'
export type RotationStatusFilter = 'active' | 'all'
type ViewFilter = OrderHealth | 'live' | ''

const props = withDefaults(defineProps<{
  dayFilter?: RotationDayFilter
  statusFilter?: RotationStatusFilter
}>(), {
  dayFilter: 'today',
  statusFilter: 'active',
})

const axes = ref<string[]>(['vertical', 'country', 'payment_model'])
const nodes = ref<RotationNode[]>([])
const loading = ref(true)
const error = ref('')
const expanded = reactive<Record<string, boolean>>({})
const now = ref(Date.now())
const viewFilter = ref<ViewFilter>('')
let tick: ReturnType<typeof setInterval> | undefined

const dayIso = computed(() => {
  const today = dayIn(Date.now(), browserZone)
  if (props.dayFilter === 'tomorrow') {
    return shiftDay(today, 1)
  }
  return today
})

const visibleNodes = computed(() => filterNodes(nodes.value, true))

const emptyHint = computed(() => {
  if (viewFilter.value === 'red') {
    return 'No orders need attention in this view.'
  }
  if (viewFilter.value === 'yellow') {
    return 'Nothing on watch in this view.'
  }
  if (viewFilter.value === 'green') {
    return 'No on-track orders in this view.'
  }
  if (viewFilter.value === 'live') {
    return 'No orders are live in their call-center window right now.'
  }
  const scope = props.statusFilter === 'active' ? 'active day orders' : 'day orders'
  if (props.dayFilter === 'today') {
    return `No ${scope} for today.`
  }
  return `No ${scope} for tomorrow.`
})

/** Day + status scope only — badge counts ignore the traffic-light / live filter. */
const scopedOrders = computed(() => collectOrders(filterNodes(nodes.value, false)))

const orderCount = computed(() => scopedOrders.value.length)

const redCount = computed(() => scopedOrders.value.filter((order) => orderHealth(order, now.value) === 'red').length)
const yellowCount = computed(() => scopedOrders.value.filter((order) => orderHealth(order, now.value) === 'yellow').length)
const greenCount = computed(() => scopedOrders.value.filter((order) => orderHealth(order, now.value) === 'green').length)

const liveCount = computed(() =>
  scopedOrders.value.filter((order) => {
    if ((order.status || 'in_progress') !== 'in_progress') {
      return false
    }
    return rotationDeliveryChip(order, now.value) === 'live'
  }).length,
)

const waitCount = computed(() =>
  scopedOrders.value.filter((order) => {
    if ((order.status || 'in_progress') !== 'in_progress') {
      return false
    }
    return rotationDeliveryChip(order, now.value) === 'wait'
  }).length,
)

const fillSupplied = computed(() =>
  scopedOrders.value.reduce((sum, order) => sum + order.supplied, 0),
)

const fillVolume = computed(() =>
  scopedOrders.value.reduce((sum, order) => sum + order.volume, 0),
)

const fillPct = computed(() => {
  if (fillVolume.value <= 0) {
    return 0
  }
  return Math.round(Math.max(0, Math.min(100, (fillSupplied.value / fillVolume.value) * 100)))
})

const fillTone = computed(() => {
  if (fillPct.value >= 70) return 'success'
  if (fillPct.value >= 30) return 'warning'
  return 'info'
})

function toggleView(next: Exclude<ViewFilter, ''>): void {
  viewFilter.value = viewFilter.value === next ? '' : next
}

function matchesScope(order: RotationOrder): boolean {
  if (order.stock) {
    return false
  }
  if (props.statusFilter === 'active' && (order.status || 'in_progress') !== 'in_progress') {
    return false
  }
  return order.serviceOn === dayIso.value
}

function matchesView(order: RotationOrder): boolean {
  if (!matchesScope(order)) {
    return false
  }
  if (!viewFilter.value) {
    return true
  }
  if (viewFilter.value === 'live') {
    return (order.status || 'in_progress') === 'in_progress'
      && rotationDeliveryChip(order, now.value) === 'live'
  }
  return orderHealth(order, now.value) === viewFilter.value
}

function filterPreset(preset: RotationPreset, withView: boolean): RotationPreset | null {
  const orders = preset.orders.filter(withView ? matchesView : matchesScope)
  if (orders.length === 0) {
    return null
  }
  return { ...preset, orders }
}

function filterNodes(list: RotationNode[], withView: boolean): RotationNode[] {
  const out: RotationNode[] = []
  for (const node of list) {
    if (node.children?.length) {
      const children = filterNodes(node.children, withView)
      if (children.length > 0) {
        out.push({ ...node, children, presets: undefined })
      }
      continue
    }
    const presets = (node.presets ?? [])
      .map((preset) => filterPreset(preset, withView))
      .filter((preset): preset is RotationPreset => preset !== null)
    if (presets.length > 0) {
      out.push({ ...node, children: undefined, presets })
    }
  }
  return out
}

function collectOrders(list: RotationNode[]): RotationOrder[] {
  const orders: RotationOrder[] = []
  walk(list, (node) => {
    for (const preset of node.presets ?? []) {
      orders.push(...preset.orders)
    }
  })
  return orders
}

function nodeKey(node: RotationNode, path: string): string {
  return `${path}/${node.axis}:${node.value}`
}

function walk(list: RotationNode[], visit: (node: RotationNode, path: string) => void, path = ''): void {
  for (const node of list) {
    const key = nodeKey(node, path)
    visit(node, path)
    if (node.children?.length) {
      walk(node.children, visit, key)
    }
  }
}

function seedExpanded(list: RotationNode[], path = '', depth = 0): void {
  for (const node of list) {
    const key = nodeKey(node, path)
    if (!(key in expanded)) {
      expanded[key] = depth < 2
    }
    if (node.children?.length) {
      seedExpanded(node.children, key, depth + 1)
    }
  }
}

function expandAll(): void {
  const mark = (list: RotationNode[], path = ''): void => {
    for (const node of list) {
      const key = nodeKey(node, path)
      expanded[key] = true
      if (node.children?.length) {
        mark(node.children, key)
      }
    }
  }
  mark(visibleNodes.value)
}

function collapseAll(): void {
  const mark = (list: RotationNode[], path = '', depth = 0): void => {
    for (const node of list) {
      const key = nodeKey(node, path)
      expanded[key] = depth === 0
      if (node.children?.length) {
        mark(node.children, key, depth + 1)
      }
    }
  }
  mark(visibleNodes.value)
}

function toggle(key: string): void {
  expanded[key] = !expanded[key]
}

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const today = dayIn(Date.now(), browserZone)
    const tomorrow = shiftDay(today, 1)
    const response = await api(`/organization/rotation?from=${today}&to=${tomorrow}`)
    const body = await response.json() as { error?: string; axes?: string[]; nodes?: RotationNode[] }
    if (!response.ok) {
      error.value = body.error ?? 'Could not load the rotation'
      return
    }
    if (body.axes?.length) {
      axes.value = body.axes.slice()
    }
    nodes.value = body.nodes ?? []
    now.value = Date.now()
    seedExpanded(nodes.value)
  } catch {
    error.value = 'Could not load the rotation'
  } finally {
    loading.value = false
  }
}

watch(nodes, () => {
  seedExpanded(nodes.value)
})

watch(visibleNodes, (list) => {
  seedExpanded(list)
  if (viewFilter.value) {
    expandAll()
  }
})

watch(() => [props.dayFilter, props.statusFilter] as const, () => {
  viewFilter.value = ''
})

onMounted(() => {
  tick = setInterval(() => {
    now.value = Date.now()
  }, 30_000)
  void load()
})

onUnmounted(() => {
  if (tick) {
    clearInterval(tick)
  }
})

defineExpose({ load })
</script>

<style scoped>
.rotation-panel__figures {
  margin-bottom: 16px;
}

.rotation-panel__card {
  margin-top: 0;
}

.rotation-panel__card :deep(.ui-table-card__head) {
  margin-bottom: 16px;
}

.rotation-panel__bar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 16px;
  justify-content: space-between;
  margin-bottom: 12px;
}

.rotation-panel__meta {
  display: flex;
  flex: 1 1 280px;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.rotation-panel__hint-line {
  color: var(--lm-muted);
  flex: 1 1 220px;
  font-size: 13px;
  line-height: 1.35;
  margin: 0;
  max-width: 42rem;
  min-width: 0;
}

.rotation-panel__axes {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.rotation-panel__axis {
  align-items: center;
  color: #8b879e;
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 5px;
}

.rotation-panel__axis + .rotation-panel__axis::before {
  color: #c9c6d6;
  content: '·';
  margin-right: 1px;
}

.rotation-panel__axis-step {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 10px;
  font-weight: 700;
  height: 16px;
  justify-content: center;
  width: 16px;
}

.rotation-panel__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-left: auto;
}

.rotation-panel__status,
.rotation-panel__error {
  font-size: 13px;
  margin: 8px 0 0;
}

.rotation-panel__status {
  color: var(--lm-muted);
}

.rotation-panel__error {
  color: rgb(var(--v-theme-error));
}

@media (max-width: 700px) {
  .rotation-panel__bar {
    justify-content: center;
  }

  .rotation-panel__meta {
    flex: 1 1 100%;
    justify-content: center;
  }

  .rotation-panel__axes {
    justify-content: center;
  }

  .rotation-panel__actions {
    justify-content: center;
    margin-left: 0;
    width: 100%;
  }
}
</style>
