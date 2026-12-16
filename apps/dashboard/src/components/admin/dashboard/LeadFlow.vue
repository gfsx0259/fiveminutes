<template>
  <UiEmpty
    v-if="totals.received < 1"
    icon="mdi-call-split"
    title="No leads in this period"
    text="When affiliates send leads, you see here how many were sold, approved or went to stock."
    compact
    plain
  />
  <div v-else class="lead-flow-wrap">
    <div class="lead-flow">
      <div class="lead-flow__visual">
        <RouterLink class="lead-flow__total" to="/performance">
          <strong>{{ count(totals.received) }}</strong>
          <span>leads received</span>
          <em>{{ percent(soldShare) }} sold</em>
        </RouterLink>
        <div class="lead-flow__bar" role="img" :aria-label="`${percent(soldShare)} sold, ${percent(1 - soldShare)} unsold`">
          <RouterLink
            v-for="part in top"
            :key="part.key"
            class="lead-flow__segment"
            :style="{ flexGrow: part.value, background: part.color }"
            :to="part.to"
            :title="`${part.label}: ${count(part.value)}`"
          />
        </div>
        <svg class="lead-flow__link" viewBox="0 0 100 22" preserveAspectRatio="none" aria-hidden="true">
          <path :d="`M0 0H${(soldShare * 100).toFixed(2)}L100 22H0Z`" />
        </svg>
        <div class="lead-flow__bar" role="img" :aria-label="outcomes.map((part) => `${part.label} ${percent(part.share)}`).join(', ')">
          <RouterLink
            v-for="part in outcomes"
            :key="part.key"
            class="lead-flow__segment"
            :style="{ flexGrow: part.value, background: part.color }"
            :to="part.to"
            :title="`${part.label}: ${count(part.value)}`"
          />
        </div>
      </div>

      <div class="lead-flow__details">
        <ul class="lead-flow__legend">
          <li>
            <RouterLink class="lead-flow__row lead-flow__row--main" :to="top[0].to">
              <i :style="{ background: top[0].color }" />
              <span class="lead-flow__label">Sold to partners</span>
              <b>{{ count(totals.sold) }}</b>
              <small>{{ percent(soldShare) }}</small>
            </RouterLink>
            <ul class="lead-flow__sub">
              <li v-for="part in outcomes" :key="part.key">
                <RouterLink class="lead-flow__row" :to="part.to">
                  <i :style="{ background: part.color }" />
                  <span class="lead-flow__label">{{ part.label }}</span>
                  <b>{{ count(part.value) }}</b>
                  <small>{{ percent(part.share) }}</small>
                </RouterLink>
              </li>
            </ul>
          </li>
          <li>
            <RouterLink class="lead-flow__row lead-flow__row--main" :to="top[1].to">
              <i :style="{ background: top[1].color }" />
              <span class="lead-flow__label">Unsold, went to stock</span>
              <b>{{ count(totals.unsold) }}</b>
              <small>{{ percent(1 - soldShare) }}</small>
            </RouterLink>
          </li>
        </ul>
        <p class="lead-flow__foot">Top level is the share of leads received, the outcomes are the share of leads sold.</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { SUCCESS_STRONG } from '@/palette'
import { percent } from '@/purchases'
import { count, type MarketTotals } from '@/components/admin/dashboard/marketMetrics'

interface Part {
  key: string
  label: string
  value: number
  share: number
  color: string
  to: RouteLocationRaw
}

const props = defineProps<{
  totals: MarketTotals
}>()

const soldShare = computed(() => (props.totals.received > 0 ? Math.min(1, props.totals.sold / props.totals.received) : 0))

const top = computed((): Part[] => [
  { key: 'sold', label: 'Sold to partners', value: props.totals.sold, share: soldShare.value, color: '#5b45e8', to: '/performance' },
  { key: 'unsold', label: 'Unsold, went to stock', value: props.totals.unsold, share: 1 - soldShare.value, color: '#c9bfff', to: '/warehouse' },
])

const outcomes = computed((): Part[] => {
  const sold = props.totals.sold || 1
  return [
    { key: 'cpl', label: 'CPL, paid on delivery', value: props.totals.paidOnDelivery, color: '#8d7bf5', to: '/leads' },
    { key: 'approved', label: 'Approved', value: props.totals.approved, color: SUCCESS_STRONG, to: '/leads' },
    { key: 'rejected', label: 'Rejected', value: props.totals.rejected, color: '#e0607e', to: '/leads' },
    { key: 'waiting', label: 'Waiting for a decision', value: props.totals.waiting, color: '#d9a13b', to: '/leads' },
  ].map((part) => ({ ...part, share: part.value / sold }))
})
</script>

<style scoped>
.lead-flow-wrap {
  container-type: inline-size;
  min-width: 0;
}

.lead-flow {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
}

.lead-flow__visual,
.lead-flow__details {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

@container (min-width: 620px) {
  .lead-flow {
    align-items: start;
    column-gap: 32px;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }

  .lead-flow__legend {
    margin-top: 0;
  }
}

.lead-flow__total {
  align-items: baseline;
  border-radius: 8px;
  color: inherit;
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
  margin-bottom: 12px;
  text-decoration: none;
}

.lead-flow__total strong {
  color: var(--lm-foreground);
  font-size: 26px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  letter-spacing: -0.5px;
  line-height: 1.1;
}

.lead-flow__total span {
  color: var(--lm-muted);
  font-size: 13px;
}

.lead-flow__total em {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  font-size: 12px;
  font-style: normal;
  font-weight: 600;
  margin-left: auto;
  padding: 3px 9px;
}

.lead-flow__total:hover span {
  color: var(--lm-primary-deep);
  text-decoration: underline;
}

.lead-flow__bar {
  border-radius: 7px;
  display: flex;
  gap: 2px;
  height: 14px;
  overflow: hidden;
}

.lead-flow__segment {
  display: block;
  flex-basis: 0;
  min-width: 3px;
  transition: filter 0.12s ease;
}

.lead-flow__segment:hover,
.lead-flow__segment:focus-visible {
  filter: brightness(1.12);
  outline: none;
}

.lead-flow__link {
  display: block;
  height: 22px;
  width: 100%;
}

.lead-flow__link path {
  fill: color-mix(in srgb, var(--lm-primary) 14%, #fff);
}

.lead-flow__legend,
.lead-flow__sub {
  list-style: none;
  margin: 0;
  padding: 0;
}

.lead-flow__legend {
  margin-top: 12px;
}

.lead-flow__sub {
  border-left: 2px solid var(--lm-lavender);
  margin: 2px 0 4px 12px;
  padding-left: 4px;
}

.lead-flow__row {
  align-items: center;
  border-radius: 8px;
  color: inherit;
  display: grid;
  font-size: 13px;
  gap: 8px;
  grid-template-columns: 10px minmax(0, 1fr) auto 46px;
  min-height: 32px;
  padding: 0 8px;
  text-decoration: none;
  transition: background 0.12s ease;
}

.lead-flow__row:hover,
.lead-flow__row:focus-visible {
  background: #f6f4ff;
  outline: none;
}

.lead-flow__row i {
  border-radius: 3px;
  height: 10px;
  width: 10px;
}

.lead-flow__row--main {
  font-weight: 600;
}

.lead-flow__label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lead-flow__row b {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  text-align: right;
}

.lead-flow__row--main b {
  font-weight: 700;
}

.lead-flow__row small {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  text-align: right;
}

.lead-flow__foot {
  color: var(--lm-muted);
  font-size: 11.5px;
  line-height: 1.4;
  margin: 10px 8px 0;
}
</style>
