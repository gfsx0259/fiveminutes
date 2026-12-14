<template>
  <div class="rotation-panel">
    <StatGrid :count="4" :min="150" class="rotation-panel__figures">
      <StatCard
        icon="mdi-file-tree-outline"
        label="Folders"
        :value="loading ? '—' : String(nodeCount)"
        :note="loading ? 'loading' : 'in this view'"
        tone="info"
        :loading="loading"
      />
      <StatCard
        icon="mdi-playlist-check"
        :label="statusFilter === 'active' ? 'Active orders' : 'Orders'"
        :value="loading ? '—' : String(orderCount)"
        :note="orderNote"
        tone="primary"
        :loading="loading"
      />
      <StatCard
        icon="mdi-broadcast"
        label="Live now"
        :value="loading ? '—' : String(liveCount)"
        :note="waitCount ? `${waitCount} waiting` : 'in call-center window'"
        :tone="liveCount ? 'danger' : 'success'"
        :loading="loading"
      />
      <StatCard
        icon="mdi-chart-timeline-variant"
        label="Fill"
        :value="loading ? '—' : `${fillPct}%`"
        :note="loading ? 'loading' : `${fillSupplied}/${fillVolume} leads`"
        :tone="fillTone"
        :loading="loading"
      />
    </StatGrid>

    <UiTableCard title="Rotation" class="rotation-panel__card">
      <template #subtitle>
        <p class="rotation-panel__hint-line">
          Fill is a hint for the branch. Live means the order is inside its call-center window now.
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
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { api } from '@/api'
import RotationBranch from '@/components/RotationBranch.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import {
  rotationAxisLabel,
  rotationDeliveryChip,
  type RotationNode,
  type RotationOrder,
  type RotationPreset,
} from '@/rotation'
import { browserZone, dayIn, shiftDay } from '@/zonedPeriod'

export type RotationDayFilter = 'today' | 'tomorrow'
export type RotationStatusFilter = 'active' | 'all'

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

const dayIso = computed(() => {
  const today = dayIn(Date.now(), browserZone)
  if (props.dayFilter === 'tomorrow') {
    return shiftDay(today, 1)
  }
  return today
})

const visibleNodes = computed(() => filterNodes(nodes.value))

const emptyHint = computed(() => {
  const scope = props.statusFilter === 'active' ? 'active day orders' : 'day orders'
  if (props.dayFilter === 'today') {
    return `No ${scope} for today.`
  }
  return `No ${scope} for tomorrow.`
})

const nodeCount = computed(() => countNodes(visibleNodes.value))

const visibleOrders = computed(() => {
  const list: RotationOrder[] = []
  walk(visibleNodes.value, (node) => {
    for (const preset of node.presets ?? []) {
      list.push(...preset.orders)
    }
  })
  return list
})

const orderCount = computed(() => visibleOrders.value.length)

const liveCount = computed(() =>
  visibleOrders.value.filter((order) => {
    if ((order.status || 'in_progress') !== 'in_progress') {
      return false
    }
    return rotationDeliveryChip(order, now.value) === 'live'
  }).length,
)

const waitCount = computed(() =>
  visibleOrders.value.filter((order) => {
    if ((order.status || 'in_progress') !== 'in_progress') {
      return false
    }
    return rotationDeliveryChip(order, now.value) === 'wait'
  }).length,
)

const fillSupplied = computed(() =>
  visibleOrders.value.reduce((sum, order) => sum + order.supplied, 0),
)

const fillVolume = computed(() =>
  visibleOrders.value.reduce((sum, order) => sum + order.volume, 0),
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

const orderNote = computed(() => {
  if (loading.value) {
    return 'loading'
  }
  return props.statusFilter === 'active' ? 'active day orders' : 'day orders in view'
})

function matchesOrder(order: RotationOrder): boolean {
  if (order.stock) {
    return false
  }
  if (props.statusFilter === 'active' && (order.status || 'in_progress') !== 'in_progress') {
    return false
  }
  return order.serviceOn === dayIso.value
}

function filterPreset(preset: RotationPreset): RotationPreset | null {
  const orders = preset.orders.filter(matchesOrder)
  if (orders.length === 0) {
    return null
  }
  return { ...preset, orders }
}

function filterNodes(list: RotationNode[]): RotationNode[] {
  const out: RotationNode[] = []
  for (const node of list) {
    if (node.children?.length) {
      const children = filterNodes(node.children)
      if (children.length > 0) {
        out.push({ ...node, children, presets: undefined })
      }
      continue
    }
    const presets = (node.presets ?? [])
      .map(filterPreset)
      .filter((preset): preset is RotationPreset => preset !== null)
    if (presets.length > 0) {
      out.push({ ...node, children: undefined, presets })
    }
  }
  return out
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

function countNodes(list: RotationNode[]): number {
  let n = 0
  walk(list, () => { n += 1 })
  return n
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
    const response = await api('/organization/rotation')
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
})

onMounted(() => {
  void load()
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
