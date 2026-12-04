<template>
  <div class="rotation-panel">
    <div class="rotation-panel__toolbar">
      <div class="rotation-panel__meta">
        <span v-if="!loading && !error" class="rotation-panel__stat">
          {{ nodeCount }} folders · {{ orderCount }} active orders
        </span>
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

    <p v-if="loading" class="rotation-panel__hint">Loading rotation…</p>
    <p v-else-if="error" class="rotation-panel__error">{{ error }}</p>
    <p v-else-if="visibleNodes.length === 0" class="rotation-panel__hint">
      {{ emptyHint }}
    </p>
    <RotationBranch
      v-else
      :nodes="visibleNodes"
      :axes="axes"
      :expanded="expanded"
      @toggle="toggle"
      @changed="load()"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { api } from '@/api'
import RotationBranch from '@/components/RotationBranch.vue'
import UiButton from '@/components/ui/UiButton.vue'
import {
  rotationAxisLabel,
  type RotationNode,
  type RotationOrder,
  type RotationPreset,
} from '@/rotation'
import { browserZone, dayIn, shiftDay } from '@/zonedPeriod'

export type RotationDayFilter = 'all' | 'today' | 'tomorrow'
export type RotationStockFilter = 'day' | 'stock' | 'all'

const props = withDefaults(defineProps<{
  dayFilter?: RotationDayFilter
  stockFilter?: RotationStockFilter
}>(), {
  dayFilter: 'all',
  stockFilter: 'day',
})

const axes = ref<string[]>(['vertical', 'country', 'payment_model'])
const nodes = ref<RotationNode[]>([])
const loading = ref(true)
const error = ref('')
const expanded = reactive<Record<string, boolean>>({})

const dayIso = computed(() => {
  const today = dayIn(Date.now(), browserZone)
  if (props.dayFilter === 'tomorrow') {
    return shiftDay(today, 1)
  }
  return today
})

const visibleNodes = computed(() => filterNodes(nodes.value))

const emptyHint = computed(() => {
  if (props.stockFilter === 'stock') {
    return 'No active stock orders.'
  }
  if (props.dayFilter === 'all') {
    return 'No presets with active orders yet.'
  }
  if (props.dayFilter === 'today') {
    return 'No active orders for today.'
  }
  return 'No active orders for tomorrow.'
})

const nodeCount = computed(() => countNodes(visibleNodes.value))
const orderCount = computed(() => {
  let total = 0
  walk(visibleNodes.value, (node) => {
    for (const preset of node.presets ?? []) {
      total += preset.orders.length
    }
  })
  return total
})

function matchesStock(order: RotationOrder): boolean {
  if (props.stockFilter === 'day') {
    return !order.stock
  }
  if (props.stockFilter === 'stock') {
    return order.stock
  }
  return true
}

function matchesDay(order: RotationOrder): boolean {
  if (props.dayFilter === 'all') {
    return true
  }
  if (order.stock) {
    return props.dayFilter === 'today'
  }
  return order.serviceOn === dayIso.value
}

function matchesOrder(order: RotationOrder): boolean {
  return matchesStock(order) && matchesDay(order)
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
.rotation-panel__toolbar {
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: space-between;
  margin-bottom: 16px;
}

.rotation-panel__meta {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.rotation-panel__stat {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
}

.rotation-panel__axes {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.rotation-panel__axis {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 0;
  color: #8b879e;
  display: inline-flex;
  font-size: 12px;
  font-weight: 500;
  gap: 5px;
  padding: 0;
}

.rotation-panel__axis + .rotation-panel__axis::before {
  color: #c9c6d6;
  content: '·';
  margin-right: 1px;
}

.rotation-panel__axis-step {
  align-items: center;
  background: #eceaf3;
  border-radius: 999px;
  color: #6f6a84;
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

.rotation-panel__hint,
.rotation-panel__error {
  font-size: 13px;
  margin: 8px 0 0;
}

.rotation-panel__hint {
  color: var(--lm-muted);
}

.rotation-panel__error {
  color: rgb(var(--v-theme-error));
}

@media (max-width: 700px) {
  .rotation-panel__actions {
    margin-left: 0;
    width: 100%;
  }
}
</style>
