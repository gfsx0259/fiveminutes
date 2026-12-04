<template>
  <ul class="rt-branch" :class="{ 'rt-branch--root': depth === 0 }">
    <li
      v-for="node in nodes"
      :key="`${path}/${node.axis}:${node.value}`"
      class="rt-node"
      :style="{ '--rt-depth': depth }"
    >
      <button
        type="button"
        class="rt-folder"
        :aria-expanded="isOpen(node)"
        @click="emitToggle(node)"
      >
        <span class="rt-folder__chevron" :class="{ 'rt-folder__chevron--open': isOpen(node) }">
          <v-icon icon="mdi-chevron-right" size="18" />
        </span>
        <span class="rt-folder__label">
          <CountryPick v-if="node.axis === 'country'" :code="node.value" label="name" :size="16" />
          <template v-else>
            <v-icon
              v-if="node.axis === 'vertical'"
              :icon="verticalIcon(node.value)"
              :color="verticalColor(node.value)"
              size="18"
            />
            <v-icon
              v-else-if="node.axis === 'traffic_source'"
              :icon="trafficIcon(node.value)"
              :color="trafficColor(node.value)"
              size="18"
            />
            <span>{{ rotationValueLabel(node.axis, node.value) }}</span>
          </template>
        </span>
        <span class="rt-folder__spacer" />
        <span class="rt-cap" :title="`${cap(node).supplied} / ${cap(node).volume}`">
          <span class="rt-cap__nums">{{ cap(node).supplied }}/{{ cap(node).volume }}</span>
          <span class="rt-cap__track" aria-hidden="true">
            <span class="rt-cap__fill" :style="{ width: `${capPct(node)}%` }" />
          </span>
          <span class="rt-cap__pct">{{ capPct(node) }}%</span>
        </span>
      </button>

      <div v-if="isOpen(node)" class="rt-body">
        <RotationBranch
          v-if="node.children?.length"
          :nodes="node.children"
          :axes="axes"
          :depth="depth + 1"
          :path="nodePath(node)"
          :expanded="expanded"
          @toggle="(key) => $emit('toggle', key)"
          @changed="$emit('changed')"
        />

        <ul v-if="leafRows(node).length" class="rt-orders">
          <li v-for="row in leafRows(node)" :key="row.order.id" class="rt-order">
            <CopyableText class="rt-order__id" :text="orderDisplayId(row.order.id)" />
            <StatusChip
              :status="deliveryChip(row.order)"
              :label="deliveryLabel(row.order)"
              :tone="deliveryTone(row.order)"
              :title="deliveryTitle(row.order)"
            />
            <span
              class="rt-order__cap"
              :title="`${row.order.supplied} / ${row.order.volume}`"
            >
              <span class="rt-order__cap-track" aria-hidden="true">
                <span
                  class="rt-order__cap-fill"
                  :style="{ width: `${orderPct(row.order)}%` }"
                />
              </span>
              <span class="rt-order__cap-pct">{{ orderPct(row.order) }}%</span>
            </span>
            <span class="rt-order__preset" :title="row.presetLabel">{{ row.presetLabel }}</span>
            <span class="rt-order__tail">
              <RouterLink
                v-if="row.order.partnerId"
                class="rt-order__partner"
                :to="`/users/${row.order.partnerId}`"
                :title="row.order.partnerEmail || 'Open partner'"
                @click.stop
              >
                <v-icon icon="mdi-account-outline" size="16" />
                <span>{{ row.order.partnerEmail || 'Partner' }}</span>
              </RouterLink>
              <span v-else-if="row.order.partnerEmail" class="rt-order__partner" :title="row.order.partnerEmail">
                {{ row.order.partnerEmail }}
              </span>
              <span class="rt-order__window">{{ row.order.opensAt }}–{{ row.order.closesAt }}</span>
            </span>
            <div v-if="canManageOrders" class="rt-order__actions" @click.stop>
              <v-menu location="bottom end" content-class="rt-order-menu">
                <template #activator="{ props: menuProps }">
                  <button
                    type="button"
                    class="rt-order__more"
                    :disabled="acting === row.order.id"
                    :aria-label="`More actions for order ${orderDisplayId(row.order.id)}`"
                    title="More"
                    v-bind="menuProps"
                  >
                    <v-icon icon="mdi-dots-horizontal" size="20" />
                  </button>
                </template>
                <div class="rt-order-menu__list">
                  <button
                    v-if="(row.order.status || 'in_progress') === 'in_progress'"
                    type="button"
                    class="rt-order-menu__item"
                    :disabled="acting === row.order.id"
                    @click="act(row.order.id, 'pause')"
                  >
                    <v-icon icon="mdi-pause-circle-outline" size="18" class="rt-order-menu__icon" />
                    Pause
                  </button>
                  <button
                    v-if="row.order.status === 'paused'"
                    type="button"
                    class="rt-order-menu__item"
                    :disabled="acting === row.order.id"
                    @click="act(row.order.id, 'resume')"
                  >
                    <v-icon icon="mdi-play-circle-outline" size="18" class="rt-order-menu__icon" />
                    Resume
                  </button>
                  <button
                    v-if="(row.order.status || 'in_progress') !== 'finished'"
                    type="button"
                    class="rt-order-menu__item"
                    :disabled="acting === row.order.id"
                    @click="act(row.order.id, 'finish')"
                  >
                    <v-icon icon="mdi-flag-checkered" size="18" class="rt-order-menu__icon" />
                    Finish
                  </button>
                </div>
              </v-menu>
            </div>
          </li>
        </ul>
        <p v-else-if="node.presets?.length" class="rt-orders__empty">No active orders</p>
      </div>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import CopyableText from '@/components/CopyableText.vue'
import CountryPick from '@/components/CountryPick.vue'
import StatusChip from '@/components/StatusChip.vue'
import { showErrorToast, showToast } from '@/composables/useToast'
import { orderDisplayId, presetDisplayId } from '@/orderDisplay'
import {
  trafficColor,
  trafficIcon,
  verticalColor,
  verticalIcon,
} from '@/marketOptions'
import {
  nodeCap,
  presetRemainder,
  rotationDeliveryChip,
  rotationValueLabel,
  type RotationCap,
  type RotationDeliveryChip,
  type RotationNode,
  type RotationOrder,
  type RotationPreset,
} from '@/rotation'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'

const props = withDefaults(defineProps<{
  nodes: RotationNode[]
  axes: string[]
  depth?: number
  path?: string
  expanded?: Record<string, boolean>
}>(), {
  depth: 0,
  path: '',
  expanded: () => ({}),
})

const emit = defineEmits<{
  toggle: [key: string]
  changed: []
}>()

const session = useSessionStore()
const market = useMarketStore()
const canManageOrders = computed(() => session.can('orders.manage'))
const acting = ref('')
const now = ref(Date.now())
let tick: ReturnType<typeof setInterval> | undefined

onMounted(() => {
  tick = setInterval(() => {
    now.value = Date.now()
  }, 30_000)
})

onUnmounted(() => {
  if (tick) {
    clearInterval(tick)
  }
})

const actionToasts: Record<'pause' | 'resume' | 'finish', string> = {
  pause: 'Order paused',
  resume: 'Order resumed',
  finish: 'Order finished',
}

function deliveryChip(order: RotationOrder): RotationDeliveryChip {
  return rotationDeliveryChip(order, now.value)
}

function deliveryLabel(order: RotationOrder): string {
  const chip = deliveryChip(order)
  if (chip === 'live') return 'Live'
  if (chip === 'wait') return 'Wait'
  return 'Stock'
}

function deliveryTone(order: RotationOrder): string {
  const chip = deliveryChip(order)
  if (chip === 'live') return 'error'
  if (chip === 'wait') return 'lavender'
  return 'default'
}

function deliveryTitle(order: RotationOrder): string {
  const chip = deliveryChip(order)
  if (chip === 'live') return 'Accepting leads in the call-center window'
  if (chip === 'wait') return 'Scheduled, outside the call-center window'
  return 'Stock order'
}

function orderPct(order: RotationOrder): number {
  if (order.volume <= 0) {
    return 0
  }
  return Math.round(Math.max(0, Math.min(100, (order.supplied / order.volume) * 100)))
}

async function act(id: string, action: 'pause' | 'resume' | 'finish'): Promise<void> {
  acting.value = id
  try {
    await market.actOrder(id, action)
    showToast(actionToasts[action])
    emit('changed')
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not update order')
  } finally {
    acting.value = ''
  }
}

function nodePath(node: RotationNode): string {
  return `${props.path}/${node.axis}:${node.value}`
}

function isOpen(node: RotationNode): boolean {
  const key = nodePath(node)
  if (key in props.expanded) {
    return props.expanded[key]
  }
  return props.depth < 2
}

function emitToggle(node: RotationNode): void {
  emit('toggle', nodePath(node))
}

function cap(node: RotationNode): RotationCap {
  return nodeCap(node)
}

function capPct(node: RotationNode): number {
  const { supplied, volume } = cap(node)
  if (volume <= 0) {
    return 0
  }
  return Math.round(Math.max(0, Math.min(100, (supplied / volume) * 100)))
}

type LeafRow = {
  order: RotationOrder
  presetLabel: string
}

function presetLabel(preset: RotationPreset): string {
  const remainder = presetRemainder(preset, props.axes)
  return remainder
    ? `${presetDisplayId(preset.id)} · ${remainder}`
    : presetDisplayId(preset.id)
}

function leafRows(node: RotationNode): LeafRow[] {
  const rows: LeafRow[] = []
  for (const preset of node.presets ?? []) {
    const label = presetLabel(preset)
    for (const order of preset.orders) {
      rows.push({ order, presetLabel: label })
    }
  }
  return rows
}
</script>

<style scoped>
.rt-branch {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.rt-branch--root {
  gap: 10px;
}

.rt-node {
  position: relative;
}

.rt-folder {
  align-items: center;
  appearance: none;
  background: #fff;
  border: 1px solid #ebeaf2;
  border-radius: 10px;
  color: #101024;
  cursor: pointer;
  display: flex;
  gap: 8px;
  min-height: 42px;
  padding: 6px 12px 6px 6px;
  text-align: left;
  transition: border-color 0.15s ease, background 0.15s ease;
  width: 100%;
}

.rt-folder:hover {
  background: #faf9fd;
  border-color: #ddd9ec;
}

.rt-folder:focus-visible {
  outline: 2px solid #3512bc;
  outline-offset: 2px;
}

.rt-folder__chevron {
  align-items: center;
  color: #7a7598;
  display: inline-flex;
  flex-shrink: 0;
  height: 28px;
  justify-content: center;
  transition: transform 0.18s ease;
  width: 28px;
}

.rt-folder__chevron--open {
  transform: rotate(90deg);
}

.rt-folder__label {
  align-items: center;
  display: inline-flex;
  flex-wrap: nowrap;
  font-size: 14px;
  font-weight: 700;
  gap: 8px;
  letter-spacing: -0.2px;
  min-width: 0;
  white-space: nowrap;
}

.rt-folder__label :deep(.country-pick) {
  width: auto;
}

.rt-folder__spacer {
  flex: 1 1 auto;
  min-width: 8px;
}

.rt-cap {
  align-items: center;
  display: inline-flex;
  flex-shrink: 0;
  gap: 10px;
  min-width: 220px;
}

.rt-cap__nums {
  color: #3d3760;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  min-width: 52px;
  text-align: right;
}

.rt-cap__track {
  background: #ebe8f6;
  border-radius: 999px;
  flex: 1 1 auto;
  height: 6px;
  min-width: 120px;
  overflow: hidden;
  width: 140px;
}

.rt-cap__fill {
  background: #3512bc;
  border-radius: inherit;
  display: block;
  height: 100%;
  transition: width 0.25s ease;
}

.rt-cap__pct {
  color: var(--lm-muted);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  min-width: 32px;
}

.rt-body {
  border-left: 2px solid #e4e0f4;
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 6px 0 2px 20px;
  padding: 4px 0 2px 12px;
}

.rt-orders {
  display: flex;
  flex-direction: column;
  gap: 6px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.rt-order {
  align-items: center;
  background: #fff;
  border: 1px solid #f0eef7;
  border-radius: 10px;
  display: grid;
  gap: 8px 12px;
  grid-template-columns: minmax(72px, auto) auto minmax(120px, 160px) minmax(0, 1fr) auto auto;
  padding: 8px 10px;
}

.rt-order__id {
  color: var(--lm-primary-deep);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
}

.rt-order__cap {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.rt-order__cap-track {
  background: #ebe8f6;
  border-radius: 999px;
  flex: 1 1 auto;
  height: 6px;
  min-width: 72px;
  overflow: hidden;
}

.rt-order__cap-fill {
  background: #3512bc;
  border-radius: inherit;
  display: block;
  height: 100%;
  transition: width 0.25s ease;
}

.rt-order__cap-pct {
  color: var(--lm-muted);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  min-width: 28px;
}

.rt-order__window {
  color: #3d3760;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 650;
  white-space: nowrap;
}

.rt-order__preset {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 550;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rt-order__tail {
  align-items: center;
  display: inline-flex;
  gap: 12px;
  justify-content: flex-end;
  min-width: 0;
}

.rt-order__partner {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 550;
  max-width: 220px;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

a.rt-order__partner {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  gap: 5px;
  text-decoration: none;
}

a.rt-order__partner > span {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

a.rt-order__partner:hover,
a.rt-order__partner:focus-visible {
  color: #3512bc;
  outline: none;
}

.rt-order__actions {
  display: inline-flex;
  justify-content: flex-end;
}

.rt-order__more {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #5c6078;
  cursor: pointer;
  display: inline-flex;
  flex-shrink: 0;
  height: 34px;
  justify-content: center;
  margin: 0;
  padding: 0;
  width: 28px;
}

.rt-order__more:hover:not(:disabled),
.rt-order__more:focus-visible:not(:disabled),
.rt-order__more[aria-expanded='true'] {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.rt-order__more:disabled {
  cursor: default;
  opacity: 0.38;
  pointer-events: none;
}

.rt-order-menu__list {
  background: #fff;
  border: 1px solid #e6e7f2;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgb(16 24 40 / 10%);
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 148px;
  padding: 6px;
}

.rt-order-menu__item {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #070916;
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 8px;
  line-height: 20px;
  min-height: 36px;
  padding: 7px 12px;
  text-align: left;
  width: 100%;
}

.rt-order-menu__icon {
  color: #6b628a;
  flex-shrink: 0;
}

.rt-order-menu__item:hover:not(:disabled),
.rt-order-menu__item:focus-visible:not(:disabled) {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.rt-order-menu__item:hover:not(:disabled) .rt-order-menu__icon,
.rt-order-menu__item:focus-visible:not(:disabled) .rt-order-menu__icon {
  color: #3512bc;
}

.rt-order-menu__item:disabled {
  cursor: default;
  opacity: 0.5;
}

.rt-orders__empty {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 8px 0 0;
}

@media (max-width: 900px) {
  .rt-order {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .rt-cap {
    min-width: 140px;
  }

  .rt-cap__track {
    min-width: 72px;
    width: 88px;
  }
}
</style>

<style>
.rt-order-menu.v-overlay__content {
  background: transparent;
  border: 0;
  box-shadow: none;
  overflow: visible;
  padding: 0;
}
</style>
