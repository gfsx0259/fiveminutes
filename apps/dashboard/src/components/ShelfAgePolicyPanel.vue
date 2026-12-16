<template>
  <div class="shelf-policy">
    <p v-if="loading" class="shelf-policy__loading">Loading…</p>
    <template v-else>
      <div
        ref="trackEl"
        class="shelf-policy__track"
        :class="{ 'shelf-policy__track--dragging': dragIndex !== null }"
        role="group"
        aria-label="Shelf age zones. Drag boundaries to resize."
      >
        <div class="shelf-policy__segs">
          <article
            v-for="zone in zones"
            :key="zone.id"
            class="shelf-policy__seg"
            :class="`shelf-policy__seg--${zone.id}`"
            :style="{ width: `${zone.barPct}%` }"
            :data-zone="zone.id"
          >
            <header class="shelf-policy__seg-head">
              <strong>{{ zone.label }}</strong>
              <small>{{ zone.rangeLabel }}</small>
            </header>
            <div class="shelf-policy__seg-price">
              <span class="shelf-policy__price-value">${{ zone.price }}</span>
              <span class="shelf-policy__price-note">at ${{ exampleBase }}</span>
            </div>
            <div class="shelf-policy__seg-discount">
              <template v-if="zone.discountKey">
                <label class="shelf-policy__discount-label" :for="`zone-discount-${zone.id}`">
                  Stock price
                </label>
                <div class="shelf-policy__discount-row">
                  <UiInput
                    :id="`zone-discount-${zone.id}`"
                    v-model="discounts[zone.discountKey]"
                    class="shelf-policy__discount-input"
                    type="number"
                    min="1"
                    max="99"
                    :aria-label="`${zone.label} discount percent`"
                  />
                  <span class="shelf-policy__discount-suffix">% off</span>
                </div>
              </template>
              <p v-else class="shelf-policy__live-note">Day orders only · 0% off</p>
            </div>
          </article>
        </div>

        <button
          v-for="handle in handles"
          :key="handle.index"
          type="button"
          class="shelf-policy__handle"
          :class="{ 'shelf-policy__handle--active': dragIndex === handle.index }"
          :style="{ left: `${handle.leftPct}%` }"
          :aria-label="handle.ariaLabel"
          :aria-valuemin="handle.min"
          :aria-valuemax="handle.max"
          :aria-valuenow="handle.value"
          :aria-valuetext="formatMinutes(handle.value)"
          role="slider"
          @pointerdown="startDrag(handle.index, $event)"
          @keydown="onHandleKey(handle.index, $event)"
        >
          <svg class="shelf-policy__handle-grip" viewBox="0 0 34 26" fill="none" aria-hidden="true">
            <path d="M11 6 5 13l6 7" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M17 5v16" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" />
            <path d="M23 6l6 7-6 7" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <span
            v-if="dragIndex === handle.index"
            class="shelf-policy__handle-tip"
          >
            {{ formatMinutes(handle.value) }}
          </span>
        </button>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import UiInput from '@/components/ui/UiInput.vue'
import type { ShelfAgePolicy } from '@/stores/market'

const HORIZON = 2880
const MIN_GAP = 5
const STEP = 5
/** Soft floor so Live/Fresh stay readable on a long horizon. */
const FLOOR_PCT = 9
const REMAIN_PCT = 100 - FLOOR_PCT * 4
const exampleBase = 1

const props = defineProps<{
  policy: ShelfAgePolicy | null
  loading?: boolean
}>()

const emit = defineEmits<{
  'update:policy': [ShelfAgePolicy]
}>()

const trackEl = ref<HTMLElement | null>(null)
const dragIndex = ref<number | null>(null)
const boundaries = reactive([30, 120, 360])

const discounts = reactive({
  fresh: '10',
  good: '30',
  expired: '70',
})

function formatMinutes(minutes: number): string {
  if (minutes < 60) {
    return `${minutes}m`
  }
  if (minutes < 1440) {
    const hours = minutes / 60
    return Number.isInteger(hours) ? `${hours}h` : `${hours.toFixed(1)}h`
  }
  const days = minutes / 1440
  return Number.isInteger(days) ? `${days}d` : `${days.toFixed(1)}d`
}

function effectivePrice(base: number, discountPercent: number): string {
  const cents = Math.round(base * 100 * (100 - discountPercent) / 100)
  return (cents / 100).toFixed(2)
}

function spanMinutes(): number[] {
  const [liveEnd, freshEnd, goodEnd] = boundaries
  return [liveEnd, freshEnd - liveEnd, goodEnd - freshEnd, HORIZON - goodEnd]
}

/** Display width % with a soft floor so early zones stay editable. */
function displayPcts(spans: number[]): number[] {
  return spans.map((span) => FLOOR_PCT + (span / HORIZON) * REMAIN_PCT)
}

/** Cumulative display % at the end of zone `index` (0..3). */
function displayCumAt(index: number, spans: number[] = spanMinutes()): number {
  return displayPcts(spans).slice(0, index + 1).reduce((sum, pct) => sum + pct, 0)
}

/**
 * Invert displayCumAt(i) → minutes for boundary i.
 * cum = (i+1)*FLOOR + boundary/HORIZON*REMAIN
 */
function minutesFromDisplayCum(index: number, cumPct: number): number {
  return ((cumPct - (index + 1) * FLOOR_PCT) / REMAIN_PCT) * HORIZON
}

function clampBoundary(index: number, raw: number): number {
  const min = index === 0 ? MIN_GAP : boundaries[index - 1] + MIN_GAP
  const max = index === 2 ? HORIZON - MIN_GAP : boundaries[index + 1] - MIN_GAP
  const snapped = Math.round(raw / STEP) * STEP
  return Math.min(max, Math.max(min, snapped))
}

function setBoundary(index: number, value: number): void {
  boundaries[index] = clampBoundary(index, value)
}

type DiscountKey = 'fresh' | 'good' | 'expired'

const zones = computed(() => {
  const [liveEnd, freshEnd, goodEnd] = boundaries
  const spans = spanMinutes()
  const pcts = displayPcts(spans)
  const freshDiscount = Number(discounts.fresh) || 0
  const goodDiscount = Number(discounts.good) || 0
  const expiredDiscount = Number(discounts.expired) || 0

  return [
    {
      id: 'live' as const,
      label: 'Live',
      rangeLabel: `0 – ${formatMinutes(liveEnd)}`,
      barPct: pcts[0],
      price: effectivePrice(exampleBase, 0),
      discountKey: null as DiscountKey | null,
    },
    {
      id: 'fresh' as const,
      label: 'Fresh',
      rangeLabel: `${formatMinutes(liveEnd)} – ${formatMinutes(freshEnd)}`,
      barPct: pcts[1],
      price: effectivePrice(exampleBase, freshDiscount),
      discountKey: 'fresh' as DiscountKey,
    },
    {
      id: 'good' as const,
      label: 'Aged',
      rangeLabel: `${formatMinutes(freshEnd)} – ${formatMinutes(goodEnd)}`,
      barPct: pcts[2],
      price: effectivePrice(exampleBase, goodDiscount),
      discountKey: 'good' as DiscountKey,
    },
    {
      id: 'expired' as const,
      label: 'Expired',
      rangeLabel: `${formatMinutes(goodEnd)} – ${formatMinutes(HORIZON)}+`,
      barPct: pcts[3],
      price: effectivePrice(exampleBase, expiredDiscount),
      discountKey: 'expired' as DiscountKey,
    },
  ]
})

const handles = computed(() => {
  const labels = ['Live ends', 'Fresh ends', 'Aged ends']
  const spans = spanMinutes()
  return boundaries.map((value, index) => {
    const min = index === 0 ? MIN_GAP : boundaries[index - 1] + MIN_GAP
    const max = index === 2 ? HORIZON - MIN_GAP : boundaries[index + 1] - MIN_GAP
    return {
      index,
      value,
      min,
      max,
      leftPct: displayCumAt(index, spans),
      ariaLabel: `${labels[index]} at ${formatMinutes(value)}. Drag to resize.`,
    }
  })
})

function minutesFromClientX(index: number, clientX: number): number {
  const track = trackEl.value
  if (!track) {
    return boundaries[index]
  }
  const rect = track.getBoundingClientRect()
  if (rect.width <= 0) {
    return boundaries[index]
  }
  const cumPct = ((clientX - rect.left) / rect.width) * 100
  return minutesFromDisplayCum(index, cumPct)
}

function onPointerMove(event: PointerEvent): void {
  if (dragIndex.value === null) {
    return
  }
  setBoundary(dragIndex.value, minutesFromClientX(dragIndex.value, event.clientX))
}

function stopDrag(): void {
  dragIndex.value = null
  window.removeEventListener('pointermove', onPointerMove)
  window.removeEventListener('pointerup', stopDrag)
  window.removeEventListener('pointercancel', stopDrag)
}

function startDrag(index: number, event: PointerEvent): void {
  if (event.button !== 0) {
    return
  }
  event.preventDefault()
  dragIndex.value = index
  setBoundary(index, minutesFromClientX(index, event.clientX))
  window.addEventListener('pointermove', onPointerMove)
  window.addEventListener('pointerup', stopDrag)
  window.addEventListener('pointercancel', stopDrag)
  ;(event.currentTarget as HTMLElement).setPointerCapture?.(event.pointerId)
}

function onHandleKey(index: number, event: KeyboardEvent): void {
  if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
    event.preventDefault()
    setBoundary(index, boundaries[index] - STEP)
    return
  }
  if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
    event.preventDefault()
    setBoundary(index, boundaries[index] + STEP)
    return
  }
  if (event.key === 'Home') {
    event.preventDefault()
    setBoundary(index, 0)
    return
  }
  if (event.key === 'End') {
    event.preventDefault()
    setBoundary(index, HORIZON)
  }
}

function applyPolicy(policy: ShelfAgePolicy): void {
  const byId = Object.fromEntries(policy.zones.map((z) => [z.id, z]))
  boundaries[0] = byId.live?.endMinutes ?? 30
  boundaries[1] = byId.fresh?.endMinutes ?? 120
  boundaries[2] = byId.good?.endMinutes ?? 360
  discounts.fresh = String(byId.fresh?.discountPercent ?? 10)
  discounts.good = String(byId.good?.discountPercent ?? 30)
  discounts.expired = String(byId.expired?.discountPercent ?? 70)
}

function buildPolicy(): ShelfAgePolicy {
  const [liveEnd, freshEnd, goodEnd] = boundaries
  return {
    horizonMinutes: HORIZON,
    zones: [
      { id: 'live', label: 'Live', startMinutes: 0, endMinutes: liveEnd, discountPercent: 0, sellableOnShelf: false },
      { id: 'fresh', label: 'Fresh', startMinutes: liveEnd, endMinutes: freshEnd, discountPercent: Number(discounts.fresh), sellableOnShelf: true },
      { id: 'good', label: 'Aged', startMinutes: freshEnd, endMinutes: goodEnd, discountPercent: Number(discounts.good), sellableOnShelf: true },
      { id: 'expired', label: 'Expired', startMinutes: goodEnd, endMinutes: null, discountPercent: Number(discounts.expired), sellableOnShelf: true },
    ],
  }
}

watch(
  () => props.policy,
  (policy) => {
    if (policy?.zones?.length) {
      applyPolicy(policy)
    }
  },
  { immediate: true },
)

watch(
  () => [boundaries[0], boundaries[1], boundaries[2], discounts.fresh, discounts.good, discounts.expired],
  () => {
    emit('update:policy', buildPolicy())
  },
)

onBeforeUnmount(() => {
  stopDrag()
})
</script>

<style scoped>
.shelf-policy__loading {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.shelf-policy__track {
  isolation: isolate;
  margin-bottom: 8px;
  position: relative;
  user-select: none;
  width: 100%;
}

.shelf-policy__track--dragging {
  cursor: ew-resize;
}

.shelf-policy__segs {
  background: rgb(91 69 232 / 6%);
  border: 1px solid var(--lm-border);
  border-radius: 16px;
  display: flex;
  min-height: 188px;
  overflow: hidden;
  width: 100%;
}

.shelf-policy__seg {
  box-sizing: border-box;
  display: grid;
  grid-template-rows: auto auto minmax(0, 1fr);
  gap: 8px;
  min-width: 0;
  overflow: hidden;
  padding: 20px 16px 14px 14px;
  position: relative;
}


.shelf-policy__seg {
  background: #fff;
  color: #101024;
}

.shelf-policy__seg--live {
  background:
    linear-gradient(var(--lavender-strong), var(--lavender-strong)) top / 100% 8px no-repeat,
    #fff;
}

.shelf-policy__seg--fresh {
  background:
    linear-gradient(var(--success-strong), var(--success-strong)) top / 100% 8px no-repeat,
    #fff;
}

.shelf-policy__seg--good {
  background:
    linear-gradient(var(--yellow-strong), var(--yellow-strong)) top / 100% 8px no-repeat,
    #fff;
}

.shelf-policy__seg--expired {
  background:
    linear-gradient(#c42f50, #c42f50) top / 100% 8px no-repeat,
    #fff;
}

.shelf-policy__seg + .shelf-policy__seg {
  box-shadow: inset 1px 0 0 var(--lm-border);
}

.shelf-policy__seg-head {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.shelf-policy__seg-head strong {
  font-size: 14px;
  font-weight: 750;
  letter-spacing: -0.2px;
  line-height: 1.2;
}

.shelf-policy__seg-head small {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 650;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shelf-policy__seg-price {
  align-items: baseline;
  display: flex;
  gap: 6px;
  min-width: 0;
  padding-right: 10px;
}

.shelf-policy__price-value {
  color: var(--lm-primary-deep);
  font-size: 20px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
  letter-spacing: -0.4px;
  line-height: 1.05;
}

.shelf-policy__price-note {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 650;
  white-space: nowrap;
}

.shelf-policy__seg-discount {
  align-self: end;
  min-width: 0;
}

.shelf-policy__discount-label {
  color: var(--lm-muted);
  display: block;
  font-size: 11px;
  font-weight: 650;
  margin-bottom: 5px;
}

.shelf-policy__discount-row {
  align-items: center;
  display: flex;
  gap: 6px;
  min-width: 0;
}

.shelf-policy__discount-input {
  flex: 0 0 4.25rem;
  max-width: 4.25rem;
}

input.shelf-policy__discount-input {
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 10px;
  box-shadow: none;
  color: #101024;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
  height: 32px;
  padding: 0 8px;
  text-align: center;
}

input.shelf-policy__discount-input:focus,
input.shelf-policy__discount-input:focus-visible {
  border-color: #9486ff;
  box-shadow: 0 0 0 3px rgb(148 134 255 / 38%);
  outline: none;
}

.shelf-policy__discount-suffix {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 650;
  white-space: nowrap;
}

.shelf-policy__live-note {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.35;
  margin: 0;
}

.shelf-policy__handle {
  appearance: none;
  background: transparent;
  border: 0;
  cursor: ew-resize;
  height: 100%;
  padding: 0;
  position: absolute;
  top: 0;
  transform: translateX(calc(-50% + 1px));
  touch-action: none;
  width: 32px;
  z-index: 2;
}

.shelf-policy__handle-grip {
  background: transparent;
  color: rgb(16 16 36 / 95%);
  display: block;
  height: 21px;
  left: 50%;
  position: absolute;
  top: 50%;
  transform: translate(-50%, calc(-50% + 10px));
  width: 27px;
}

.shelf-policy__handle:hover .shelf-policy__handle-grip,
.shelf-policy__handle:focus-visible .shelf-policy__handle-grip,
.shelf-policy__handle--active .shelf-policy__handle-grip {
  color: var(--lm-primary);
}

.shelf-policy__handle:focus-visible {
  outline: none;
}

.shelf-policy__handle-tip {
  background: #101024;
  border-radius: 8px;
  color: #fff;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  left: 50%;
  padding: 4px 8px;
  pointer-events: none;
  position: absolute;
  top: -10px;
  transform: translate(-50%, -100%);
  white-space: nowrap;
}

.shelf-policy__handle-tip::after {
  border: 5px solid transparent;
  border-top-color: #101024;
  content: '';
  left: 50%;
  position: absolute;
  top: 100%;
  transform: translateX(-50%);
}

@media (max-width: 720px) {
  .shelf-policy__segs {
    min-height: 196px;
  }

  .shelf-policy__seg {
    padding: 10px 8px;
  }

  .shelf-policy__price-value {
    font-size: 16px;
  }

  .shelf-policy__discount-input {
    max-width: 4rem;
  }
}
</style>
