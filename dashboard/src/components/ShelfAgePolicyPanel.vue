<template>
  <div class="shelf-policy">
    <p v-if="loading" class="shelf-policy__loading">Loading…</p>
    <template v-else>
      <div class="shelf-policy__bar" aria-hidden="true">
        <span
          v-for="zone in zones"
          :key="zone.id"
          class="shelf-policy__seg"
          :class="`shelf-policy__seg--${zone.id}`"
          :style="{ width: `${zone.barPct}%` }"
        />
      </div>
      <div class="shelf-policy__scale">
        <span>0</span>
        <span>{{ formatMinutes(HORIZON) }} max</span>
      </div>

      <div class="shelf-policy__zones">
        <article
          v-for="zone in zones"
          :key="zone.id"
          class="shelf-policy__zone"
          :data-zone="zone.id"
        >
          <header class="shelf-policy__zone-head">
            <span class="shelf-policy__swatch" :data-zone="zone.id" aria-hidden="true" />
            <div class="shelf-policy__zone-who">
              <strong>{{ zone.label }}</strong>
              <small>{{ zone.rangeLabel }}</small>
            </div>
            <div class="shelf-policy__zone-price">
              <span class="shelf-policy__price-value">${{ zone.price }}</span>
              <span class="shelf-policy__price-note">at ${{ exampleBase }} catalog</span>
            </div>
          </header>

          <div class="shelf-policy__zone-body">
            <div class="shelf-policy__zone-age">
              <span class="shelf-policy__field-label">Age window</span>
              <template v-if="zone.boundaryIndex !== null">
                <input
                  v-model.number="boundaries[zone.boundaryIndex]"
                  class="shelf-policy__range"
                  type="range"
                  :min="zone.boundaryMin"
                  :max="zone.boundaryMax"
                  step="5"
                  :aria-label="`${zone.label} ends at`"
                >
                <span class="shelf-policy__boundary">
                  Ends at <strong>{{ formatMinutes(boundaries[zone.boundaryIndex]) }}</strong>
                </span>
              </template>
              <span v-else class="shelf-policy__boundary shelf-policy__boundary--fixed">
                From <strong>{{ formatMinutes(boundaries[2]) }}</strong> onward
              </span>
            </div>

            <div class="shelf-policy__zone-discount">
              <span class="shelf-policy__field-label">Stock price</span>
              <template v-if="zone.discountKey">
                <div class="shelf-policy__discount-row">
                  <UiInput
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
              <p v-else class="shelf-policy__live-note">0% · day orders only, not sold from shelf</p>
            </div>
          </div>
        </article>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, watch } from 'vue'
import UiInput from '@/components/ui/UiInput.vue'
import type { ShelfAgePolicy } from '@/stores/market'

const HORIZON = 2880
const MIN_GAP = 5
const exampleBase = 1

const props = defineProps<{
  policy: ShelfAgePolicy | null
  loading?: boolean
}>()

const emit = defineEmits<{
  'update:policy': [ShelfAgePolicy]
}>()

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

type DiscountKey = 'fresh' | 'good' | 'expired'

const zones = computed(() => {
  const [liveEnd, freshEnd, goodEnd] = boundaries
  const span = HORIZON
  const freshDiscount = Number(discounts.fresh) || 0
  const goodDiscount = Number(discounts.good) || 0
  const expiredDiscount = Number(discounts.expired) || 0

  return [
    {
      id: 'live' as const,
      label: 'Live',
      rangeLabel: `0 – ${formatMinutes(liveEnd)}`,
      barPct: (liveEnd / span) * 100,
      price: effectivePrice(exampleBase, 0),
      boundaryIndex: 0 as number | null,
      boundaryMin: MIN_GAP,
      boundaryMax: freshEnd - MIN_GAP,
      discountKey: null as DiscountKey | null,
    },
    {
      id: 'fresh' as const,
      label: 'Fresh',
      rangeLabel: `${formatMinutes(liveEnd)} – ${formatMinutes(freshEnd)}`,
      barPct: ((freshEnd - liveEnd) / span) * 100,
      price: effectivePrice(exampleBase, freshDiscount),
      boundaryIndex: 1,
      boundaryMin: liveEnd + MIN_GAP,
      boundaryMax: goodEnd - MIN_GAP,
      discountKey: 'fresh' as DiscountKey,
    },
    {
      id: 'good' as const,
      label: 'Aged',
      rangeLabel: `${formatMinutes(freshEnd)} – ${formatMinutes(goodEnd)}`,
      barPct: ((goodEnd - freshEnd) / span) * 100,
      price: effectivePrice(exampleBase, goodDiscount),
      boundaryIndex: 2,
      boundaryMin: freshEnd + MIN_GAP,
      boundaryMax: HORIZON - MIN_GAP,
      discountKey: 'good' as DiscountKey,
    },
    {
      id: 'expired' as const,
      label: 'Expired',
      rangeLabel: `${formatMinutes(goodEnd)} – ${formatMinutes(HORIZON)}+`,
      barPct: ((span - goodEnd) / span) * 100,
      price: effectivePrice(exampleBase, expiredDiscount),
      boundaryIndex: null,
      boundaryMin: 0,
      boundaryMax: 0,
      discountKey: 'expired' as DiscountKey,
    },
  ]
})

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
</script>

<style scoped>
.shelf-policy__loading {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.shelf-policy__bar {
  background: rgb(91 69 232 / 8%);
  border-radius: 999px;
  display: flex;
  height: 10px;
  margin-bottom: 6px;
  overflow: hidden;
  width: 100%;
}

.shelf-policy__seg {
  display: block;
  height: 100%;
  min-width: 2px;
}

.shelf-policy__seg--live,
.shelf-policy__swatch[data-zone='live'] {
  background: #5b45e8;
}

.shelf-policy__seg--fresh,
.shelf-policy__swatch[data-zone='fresh'] {
  background: var(--stock-fresh);
}

.shelf-policy__seg--good,
.shelf-policy__swatch[data-zone='good'] {
  background: var(--stock-aged);
}

.shelf-policy__seg--expired,
.shelf-policy__swatch[data-zone='expired'] {
  background: var(--stock-expired);
}

.shelf-policy__scale {
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  justify-content: space-between;
  margin-bottom: 14px;
}

.shelf-policy__zones {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.shelf-policy__zone {
  background: #fafaff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 12px 14px;
}

.shelf-policy__zone-head {
  align-items: flex-start;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.shelf-policy__swatch {
  border-radius: 999px;
  flex: 0 0 auto;
  height: 12px;
  margin-top: 5px;
  width: 12px;
}

.shelf-policy__zone-who {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.shelf-policy__zone-who strong {
  font-size: 14px;
  font-weight: 750;
}

.shelf-policy__zone-who small {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
}

.shelf-policy__zone-price {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  align-items: flex-end;
  gap: 1px;
  text-align: right;
}

.shelf-policy__price-value {
  color: var(--lm-primary-deep);
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 750;
  letter-spacing: -0.3px;
  line-height: 1.1;
}

.shelf-policy__price-note {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 600;
}

.shelf-policy__zone-body {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 0.9fr);
}

.shelf-policy__field-label {
  color: var(--lm-muted);
  display: block;
  font-size: 11px;
  font-weight: 650;
  margin-bottom: 6px;
}

.shelf-policy__range {
  accent-color: var(--lm-primary);
  display: block;
  margin-bottom: 6px;
  width: 100%;
}

.shelf-policy__boundary {
  color: var(--lm-muted);
  font-size: 12px;
}

.shelf-policy__boundary strong {
  color: #101024;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.shelf-policy__discount-row {
  align-items: center;
  display: flex;
  gap: 8px;
}

.shelf-policy__discount-input {
  max-width: 5.5rem;
}

.shelf-policy__discount-suffix {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 650;
  white-space: nowrap;
}

.shelf-policy__live-note {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.35;
  margin: 0;
}

@media (max-width: 900px) {
  .shelf-policy__zones {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .shelf-policy__zone-body {
    grid-template-columns: 1fr;
  }
}
</style>
