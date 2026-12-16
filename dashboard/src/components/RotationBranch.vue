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
        :class="`rt-folder--depth-${Math.min(depth, 3)}`"
        :data-health="folderHealth(node) ?? undefined"
        :aria-expanded="isOpen(node)"
        @click="emitToggle(node)"
      >
        <span class="rt-folder__chevron" :class="{ 'rt-folder__chevron--open': isOpen(node) }">
          <v-icon icon="mdi-chevron-right" size="18" />
        </span>
        <span class="rt-folder__icon" aria-hidden="true">
          <CountryPick v-if="node.axis === 'country'" :code="node.value" :show-label="false" :size="18" />
          <v-icon
            v-else-if="node.axis === 'vertical'"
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
          <v-icon v-else icon="mdi-folder-outline" size="18" />
        </span>
        <span class="rt-folder__who">
          <strong class="rt-folder__title">{{ rotationValueLabel(node.axis, node.value) }}</strong>
          <small class="rt-folder__axis">{{ rotationAxisLabel(node.axis) }}</small>
        </span>
        <span class="rt-folder__facts">
          <span class="rt-folder__fact" :title="`${cap(node).supplied} / ${cap(node).volume}`">
            <span class="rt-folder__fact-label">Filled</span>
            <strong>{{ cap(node).supplied }}/{{ cap(node).volume }}</strong>
          </span>
          <span
            class="rt-folder__offers"
            :data-tone="offersTone(node)"
            :title="offersTitle(node)"
          >
            <span class="rt-folder__fact-label">Offers</span>
            <strong class="rt-cover">
              <v-icon :icon="offerCoverIcon(offersTone(node))" size="16" />
              {{ offersPctLabel(node) }}
            </strong>
          </span>
          <span class="rt-folder__meter">
            <span class="rt-folder__track" aria-hidden="true">
              <span class="rt-folder__fill" :style="{ width: `${capPct(node)}%` }" />
            </span>
            <span class="rt-folder__pct">{{ capPct(node) }}%</span>
          </span>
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
          <li
            v-for="row in leafRows(node)"
            :key="row.order.id"
            class="rt-order"
            :data-state="orderState(row.order)"
            :data-health="healthOf(row.order) ?? undefined"
          >
            <header class="rt-order__head">
              <CopyableText class="rt-order__id" :text="orderDisplayId(row.order.id)" />
              <StatusChip
                :status="chipStatus(row.order)"
                :label="chipLabel(row.order)"
                :tone="chipTone(row.order)"
                :title="chipTitle(row.order)"
              />
              <StatusChip
                v-if="healthOf(row.order)"
                :status="`health-${healthOf(row.order)}`"
                :label="healthLabel(row.order)"
                :tone="healthTone(row.order)"
                :title="healthTitle(row.order)"
              />
              <span class="rt-order__tag" :title="row.presetLabel">{{ row.presetLabel }}</span>
            </header>

            <div class="rt-order__facts">
              <div class="rt-order__fact rt-order__fact--fill">
                <span class="rt-order__fact-label">Fill</span>
                <span class="rt-order__cap" :title="`${row.order.supplied} / ${row.order.volume}`">
                  <strong>{{ row.order.supplied }}/{{ row.order.volume }}</strong>
                  <span class="rt-order__cap-track" aria-hidden="true">
                    <span class="rt-order__cap-fill" :style="{ width: `${orderPct(row.order)}%` }" />
                  </span>
                  <span class="rt-order__cap-pct">{{ orderPct(row.order) }}%</span>
                </span>
              </div>
              <div class="rt-order__fact">
                <span class="rt-order__fact-label">Window</span>
                <strong class="rt-order__window">{{ row.order.opensAt }}–{{ row.order.closesAt }}</strong>
              </div>
              <div class="rt-order__fact rt-order__fact--partner">
                <span class="rt-order__fact-label">Partner</span>
                <RouterLink
                  v-if="row.order.partnerId"
                  class="rt-order__partner"
                  :to="{ path: '/companies', query: { account: row.order.partnerId } }"
                  :title="partnerTitle(row.order)"
                  @click.stop
                >
                  <v-icon icon="mdi-domain" size="16" />
                  <span class="rt-order__company">
                    <span>{{ rotationPartner(row.order).name }}</span>
                    <small v-if="rotationPartner(row.order).who" class="rt-order__who">({{ rotationPartner(row.order).who }})</small>
                  </span>
                </RouterLink>
                <span v-else class="rt-order__partner">—</span>
              </div>
            </div>

            <div v-if="canManageOrders" class="rt-order__actions" @click.stop>
              <UiButton
                v-if="(row.order.status || 'in_progress') === 'in_progress'"
                class="rt-order__btn"
                variant="outline"
                icon="mdi-pause-circle-outline"
                :loading="acting === row.order.id"
                @click="act(row.order.id, 'pause')"
              >
                Pause
              </UiButton>
              <UiButton
                v-if="row.order.status === 'paused'"
                class="rt-order__btn"
                variant="outline"
                icon="mdi-play-circle-outline"
                :loading="acting === row.order.id"
                @click="act(row.order.id, 'resume')"
              >
                Resume
              </UiButton>
              <UiButton
                v-if="(row.order.status || 'in_progress') !== 'finished'"
                class="rt-order__btn"
                icon="mdi-flag-checkered"
                :loading="acting === row.order.id"
                @click="act(row.order.id, 'finish')"
              >
                Finish
              </UiButton>
            </div>
          </li>
        </ul>
        <p v-else-if="node.presets?.length" class="rt-orders__empty">No orders in this view</p>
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
import UiButton from '@/components/ui/UiButton.vue'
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
  nodeOfferCoverage,
  nodeOpenSeats,
  offerCoverIcon,
  offerCoverPct,
  offerCoverTone,
  orderHealth,
  presetRemainder,
  rotationAxisLabel,
  rotationDeliveryChip,
  rotationPartner,
  rotationValueLabel,
  type OfferCoverTone,
  type OrderHealth,
  type RotationCap,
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

function orderLifecycle(order: RotationOrder): string {
  return order.status || 'in_progress'
}

function orderState(order: RotationOrder): string {
  const life = orderLifecycle(order)
  if (life === 'paused' || life === 'finished') {
    return life
  }
  return rotationDeliveryChip(order, now.value)
}

function chipStatus(order: RotationOrder): string {
  return orderState(order)
}

function healthOf(order: RotationOrder): OrderHealth | null {
  return orderHealth(order, now.value)
}

function healthLabel(order: RotationOrder): string {
  const health = healthOf(order)
  if (health === 'red') return 'Attention'
  if (health === 'yellow') return 'Watch'
  if (health === 'green') return 'On track'
  return ''
}

function healthTone(order: RotationOrder): string {
  const health = healthOf(order)
  if (health === 'red') return 'error'
  if (health === 'yellow') return 'warning'
  if (health === 'green') return 'success'
  return 'default'
}

function healthTitle(order: RotationOrder): string {
  const health = healthOf(order)
  if (health === 'red') return 'Under 1 hour to close and fill below 50%'
  if (health === 'yellow') return 'Live under half full, or under 3 hours left below 70% fill'
  if (health === 'green') return 'Healthy fill or enough time left in the window'
  return ''
}

function folderHealth(node: RotationNode): OrderHealth | null {
  let worst: OrderHealth | null = null
  const rank = { red: 3, yellow: 2, green: 1 }
  const visit = (item: RotationNode): void => {
    for (const child of item.children ?? []) {
      visit(child)
    }
    for (const preset of item.presets ?? []) {
      for (const order of preset.orders) {
        const health = orderHealth(order, now.value)
        if (health === null) {
          continue
        }
        if (worst === null || rank[health] > rank[worst]) {
          worst = health
        }
      }
    }
  }
  visit(node)
  return worst
}

function chipLabel(order: RotationOrder): string {
  const life = orderLifecycle(order)
  if (life === 'paused') return 'Paused'
  if (life === 'finished') return 'Finished'
  const chip = rotationDeliveryChip(order, now.value)
  if (chip === 'live') return 'Live'
  if (chip === 'wait') return 'Wait'
  return 'Stock'
}

function chipTone(order: RotationOrder): string {
  const life = orderLifecycle(order)
  if (life === 'paused') return 'warning'
  if (life === 'finished') return 'success'
  const chip = rotationDeliveryChip(order, now.value)
  if (chip === 'live') return 'error'
  if (chip === 'wait') return 'lavender'
  return 'default'
}

function chipTitle(order: RotationOrder): string {
  const life = orderLifecycle(order)
  if (life === 'paused') return 'Paused — not accepting leads'
  if (life === 'finished') return 'Finished'
  const chip = rotationDeliveryChip(order, now.value)
  if (chip === 'live') return 'Accepting leads in the call-center window'
  if (chip === 'wait') return 'Scheduled, outside the call-center window'
  return 'Stock order'
}

function partnerTitle(order: RotationOrder): string {
  const { name, who } = rotationPartner(order)
  return who ? `Open ${name}. The order was opened by ${who}` : `Open ${name}`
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
    await market.actOrder(id, action, false)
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

function offersPct(node: RotationNode): number {
  return offerCoverPct(nodeOfferCoverage(node).remaining, nodeOpenSeats(node))
}

function offersTone(node: RotationNode): OfferCoverTone {
  return offerCoverTone(offersPct(node))
}

function offersPctLabel(node: RotationNode): string {
  const open = nodeOpenSeats(node)
  if (open <= 0 && nodeOfferCoverage(node).approved === 0) {
    return '—'
  }
  return `${offersPct(node)}%`
}

function offersTitle(node: RotationNode): string {
  const offers = nodeOfferCoverage(node)
  const open = nodeOpenSeats(node)
  const parts = [
    `Cover ${offersPct(node)}%`,
    `${offers.approved} approved · ${offers.remaining} seats on offers`,
    open > 0 ? `${open} open seats on orders` : 'orders filled',
  ]
  if (offers.pending > 0) {
    parts.push(`${offers.pending} pending`)
  }
  return parts.join(' · ')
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
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.rt-branch--root {
  gap: 12px;
}

.rt-node {
  position: relative;
}

.rt-folder {
  align-items: center;
  appearance: none;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: none;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  gap: 10px;
  min-height: 52px;
  padding: 10px 14px 10px 10px;
  text-align: left;
  transition: border-color 0.15s ease, background 0.15s ease;
  width: 100%;
}

.rt-folder--depth-0 {
  min-height: 56px;
}

.rt-folder--depth-1,
.rt-folder--depth-2,
.rt-folder--depth-3 {
  min-height: 48px;
}

.rt-folder:hover {
  background: #fbfaff;
  border-color: #d9d6ea;
}

.rt-folder:focus-visible {
  outline: 2px solid var(--lm-primary);
  outline-offset: 2px;
}

.rt-folder__chevron {
  align-items: center;
  color: var(--lm-muted);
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

.rt-folder__icon {
  align-items: center;
  background: #f4f3fb;
  border-radius: 10px;
  display: inline-flex;
  flex-shrink: 0;
  height: 34px;
  justify-content: center;
  overflow: hidden;
  width: 34px;
}

.rt-folder__icon :deep(.country-pick),
.rt-folder__icon :deep(.country-pick__flag) {
  display: inline-flex;
  justify-content: center;
  width: auto;
}

.rt-folder__who {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.rt-folder__title {
  font-size: 15px;
  font-weight: 750;
  letter-spacing: -0.2px;
  line-height: 1.2;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rt-folder--depth-0 .rt-folder__title {
  font-size: 16px;
}

.rt-folder__axis {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.02em;
  text-transform: uppercase;
}

.rt-folder__facts {
  align-items: center;
  display: inline-flex;
  flex-shrink: 0;
  gap: 14px;
  margin-left: auto;
}

.rt-folder__fact {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 64px;
}

.rt-folder__fact-label,
.rt-order__fact-label {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 600;
}

.rt-folder__fact strong {
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
}

.rt-folder__offers {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 72px;
}

.rt-cover {
  align-items: center;
  display: inline-flex;
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
  gap: 4px;
  line-height: 1.2;
}

.rt-folder__offers[data-tone='red'] .rt-cover {
  color: #c42f50;
}

.rt-folder__offers[data-tone='yellow'] .rt-cover {
  color: #c9952a;
}

.rt-folder__offers[data-tone='green'] .rt-cover {
  color: var(--success-strong, #2f9e6b);
}

.rt-folder__meter {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 140px;
}

.rt-folder__track,
.rt-order__cap-track {
  background: var(--lm-lavender);
  border-radius: 999px;
  flex: 1 1 auto;
  height: 7px;
  min-width: 88px;
  overflow: hidden;
}

.rt-folder__fill,
.rt-order__cap-fill {
  background: var(--lm-primary);
  border-radius: inherit;
  display: block;
  height: 100%;
  transition: width 0.25s ease, background-color 0.25s ease;
}

/* Traffic light lives in the fill bar — card stays monochrome. */
.rt-folder[data-health='red'] .rt-folder__fill,
.rt-order[data-health='red'] .rt-order__cap-fill {
  background: #c42f50;
}

.rt-folder[data-health='yellow'] .rt-folder__fill,
.rt-order[data-health='yellow'] .rt-order__cap-fill {
  background: #c9952a;
}

.rt-folder[data-health='green'] .rt-folder__fill,
.rt-order[data-health='green'] .rt-order__cap-fill {
  background: var(--success-strong, #2f9e6b);
}

.rt-folder__pct,
.rt-order__cap-pct {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  min-width: 34px;
}

.rt-body {
  border-left: 2px solid #e8e5f4;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 8px 0 2px 22px;
  padding: 2px 0 2px 14px;
}

.rt-orders {
  container-name: rt-orders;
  container-type: inline-size;
  display: flex;
  flex-direction: column;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.rt-order {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: none;
  display: grid;
  gap: 12px 28px;
  /* Head hugs content; facts take the leftover; actions stay compact. */
  grid-template-columns: max-content minmax(0, 1fr) auto;
  min-width: 0;
  padding: 14px 16px;
}

.rt-order[data-state='paused'],
.rt-order[data-state='finished'] {
  background: #fbfafd;
  border-color: #e8e5f4;
  opacity: 0.92;
}

.rt-order__head {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 10px;
  max-width: 22rem;
  min-width: 0;
}

.rt-order__id {
  color: var(--lm-primary-deep);
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
}

.rt-order__tag {
  background: #f4f3fb;
  border-radius: 999px;
  color: var(--lm-muted);
  font-size: 11px;
  font-variant-numeric: tabular-nums;
  font-weight: 650;
  max-width: 100%;
  overflow: hidden;
  padding: 4px 9px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rt-order__facts {
  display: grid;
  gap: 10px 32px;
  /* Fill grows; Window fixed; Partner truncates. */
  grid-template-columns: minmax(0, 2fr) max-content minmax(0, 1fr);
  min-width: 0;
  overflow: hidden;
}

.rt-order__fact {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.rt-order__fact strong {
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
}

.rt-order__fact--fill {
  min-width: 0;
}

.rt-order__fact--partner {
  max-width: 100%;
  overflow: hidden;
}

.rt-order__cap {
  align-items: center;
  display: inline-flex;
  gap: 10px;
  min-width: 0;
  width: 100%;
}

.rt-order__cap strong {
  flex: 0 0 auto;
  line-height: 1.2;
}

.rt-order__cap-track {
  flex: 1 1 140px;
  min-width: 96px;
}

.rt-order__window {
  white-space: nowrap;
}

.rt-order__partner {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  max-width: 100%;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

a.rt-order__partner {
  align-items: center;
  color: var(--lm-foreground);
  display: flex;
  gap: 5px;
  max-width: 100%;
  min-width: 0;
  overflow: hidden;
  text-decoration: none;
  width: 100%;
}

a.rt-order__partner > span {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rt-order__company {
  display: flex;
  flex-wrap: wrap;
  gap: 0 6px;
  min-width: 0;
}

.rt-order__company > * {
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

a.rt-order__partner:hover,
a.rt-order__partner:focus-visible {
  color: var(--lm-primary-deep);
  outline: none;
}

.rt-order__who {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.rt-order__actions {
  align-items: center;
  display: inline-flex;
  flex-shrink: 0;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
  margin-left: 4px;
}

.rt-order__actions :deep(.rt-order__btn.ui-btn) {
  height: 34px;
  min-width: 0;
  padding-inline: 12px;
}

.rt-orders__empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 4px 0 0;
}

/* Card width, not viewport: nested tree leaves are narrower than the page. */
/* Mid-width cards: the window time collides with the fill bar. Drop the bar and tighten the row. */
@container rt-orders (max-width: 1120px) {
  .rt-order {
    gap: 10px 16px;
    padding: 12px 14px;
  }

  .rt-order__facts {
    gap: 6px 18px;
    /* Bar is gone: Fill and Window hug the text, Partner takes the rest. */
    grid-template-columns: max-content max-content minmax(0, 1fr);
  }

  .rt-order__cap-track,
  .rt-order__cap-pct {
    display: none;
  }

  .rt-order__company {
    flex-wrap: nowrap;
  }

  .rt-order__company > :first-child {
    flex: 0 1 auto;
  }

  .rt-order__who {
    flex: 1 1 auto;
    min-width: 0;
  }

  .rt-order[data-health='red'] .rt-order__cap strong {
    color: #c42f50;
  }

  .rt-order[data-health='yellow'] .rt-order__cap strong {
    color: #c9952a;
  }

  .rt-order[data-health='green'] .rt-order__cap strong {
    color: var(--success-strong, #2f9e6b);
  }
}

@container rt-orders (max-width: 760px) {
  .rt-order {
    grid-template-columns: minmax(0, 1fr);
  }

  .rt-order__facts {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .rt-order__actions {
    justify-content: flex-start;
  }
}

@container rt-orders (max-width: 420px) {
  .rt-order__facts {
    grid-template-columns: minmax(0, 1fr);
  }

  .rt-order__cap-track {
    display: block;
    flex: 1 1 auto;
    min-width: 0;
  }

  .rt-order__cap-pct {
    display: inline;
  }

  .rt-order .rt-order__cap strong {
    color: inherit;
  }
}

@media (max-width: 980px) {
  .rt-order {
    grid-template-columns: minmax(0, 1fr);
  }

  .rt-order__facts {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .rt-order__actions {
    justify-content: flex-start;
  }

  .rt-folder__facts {
    width: 100%;
  }

  .rt-folder {
    flex-wrap: wrap;
  }
}

@media (max-width: 640px) {
  .rt-order__facts {
    grid-template-columns: minmax(0, 1fr);
  }

  .rt-folder__meter {
    min-width: 0;
    width: 100%;
  }

  .rt-body {
    margin-left: 12px;
    padding-left: 10px;
  }
}
</style>
