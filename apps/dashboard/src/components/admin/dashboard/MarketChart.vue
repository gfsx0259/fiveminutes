<template>
  <UiCard class="market-chart" :title="view === 'money' ? 'Spend and platform fee' : 'Leads received and sold'" :subtitle="subtitle">
    <template #actions>
      <UiSegmented v-model="view" :items="views" />
    </template>
    <ChartLegend class="market-chart__legend" :items="legend" />
    <UiEmpty
      v-if="empty"
      icon="mdi-chart-bar"
      :title="view === 'money' ? 'No money moved in this period' : 'No leads in this period'"
      text="Pick a longer period to see the trend."
      compact
    />
    <ComboChart
      v-else-if="view === 'money'"
      :labels="buckets.map((bucket) => bucket.label)"
      :ticks="buckets.map((bucket) => bucket.tick)"
      :bars="[{ label: 'Partner spend', color: PRIMARY, values: trend.map((item) => item.spendCents / 100) }]"
      :line="{ label: 'Platform fee', color: SUCCESS_STRONG, values: trend.map((item) => item.feeCents / 100) }"
      :left-format="compactDollars"
      :right-format="compactDollars"
      :tooltip="moneyTooltip"
      :partial-last="partialLast"
      :height="300"
    />
    <ComboChart
      v-else
      :labels="buckets.map((bucket) => bucket.label)"
      :ticks="buckets.map((bucket) => bucket.tick)"
      :bars="[
        { label: 'Sold', color: PRIMARY, values: trend.map((item) => item.sold) },
        { label: 'Unsold', color: UNSOLD, values: trend.map((item) => item.unsold) },
      ]"
      :line="{ label: 'Sold %', color: SUCCESS_STRONG, values: trend.map((item) => (item.received >= 1 ? item.sold / item.received : Number.NaN)) }"
      :line-max="1"
      :left-format="compactCount"
      :right-format="wholePercent"
      :tooltip="leadsTooltip"
      :partial-last="partialLast"
      :height="300"
    />
  </UiCard>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import type { TooltipRow } from '@/charts'
import { compactDollars, dollars } from '@/money'
import { SUCCESS_STRONG } from '@/palette'
import { percent, type Bucket, type Period } from '@/purchases'
import { count, type MarketTotals } from '@/components/admin/dashboard/marketMetrics'

const PRIMARY = '#5b45e8'
const UNSOLD = '#c9bfff'

const props = defineProps<{
  period: Period
  buckets: Bucket[]
  trend: MarketTotals[]
  totals: MarketTotals
  partialLast: boolean
}>()

const view = ref('money')
const views = [
  { title: 'Money', value: 'money' },
  { title: 'Leads', value: 'leads' },
]

const legend = computed(() => (view.value === 'money'
  ? [{ label: 'Partner spend', color: PRIMARY }, { label: 'Platform fee', color: SUCCESS_STRONG, line: true }]
  : [{ label: 'Sold', color: PRIMARY }, { label: 'Unsold, to stock', color: UNSOLD }, { label: 'Sold %', color: SUCCESS_STRONG, line: true }]))

const empty = computed(() => (view.value === 'money'
  ? props.trend.every((item) => item.spendCents < 1)
  : props.trend.every((item) => item.received < 1)))

const subtitle = computed(() => {
  const scope = `${props.period.title}, ${props.period.unit === 'hour' ? 'by hour' : 'by day'}`
  const tail = props.partialLast ? ` · ${props.period.unit === 'hour' ? 'this hour' : 'today'} is still filling up` : ''
  if (view.value === 'money') return `${scope} · ${dollars(props.totals.spendCents / 100)} spent, ${dollars(props.totals.feeCents / 100)} fee${tail}`
  return `${scope} · ${count(props.totals.received)} received, ${count(props.totals.sold)} sold${tail}`
})

function compactCount(value: number): string {
  return value >= 1000 ? `${(value / 1000).toFixed(value >= 10000 ? 0 : 1).replace(/\.0$/, '')}k` : String(Math.round(value))
}

function wholePercent(value: number): string {
  return `${Math.round(value * 100)}%`
}

function moneyTooltip(index: number): TooltipRow[] {
  const item = props.trend[index]
  if (!item) return []
  return [
    { label: 'Partner spend', value: dollars(item.spendCents / 100), color: PRIMARY },
    { label: 'Platform fee', value: dollars(item.feeCents / 100), color: SUCCESS_STRONG },
    { label: 'Paid to affiliates', value: dollars(item.paidCents / 100) },
    { label: 'Fee margin', value: item.spendCents >= 1 ? percent(item.feeCents / item.spendCents) : '—' },
  ]
}

function leadsTooltip(index: number): TooltipRow[] {
  const item = props.trend[index]
  if (!item) return []
  return [
    { label: 'Received', value: count(item.received) },
    { label: 'Sold', value: count(item.sold), color: PRIMARY },
    { label: 'Unsold, to stock', value: count(item.unsold), color: UNSOLD },
    { label: 'Sold %', value: item.received >= 1 ? percent(item.sold / item.received) : '—', color: SUCCESS_STRONG },
  ]
}
</script>

<style scoped>
.market-chart__legend {
  margin: -4px 0 10px;
}
</style>
