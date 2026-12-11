<template>
  <UiCard title="Money flow" :subtitle="subtitle">
    <template #actions>
      <ChartLegend :items="legend" />
    </template>
    <ComboChart
      :labels="buckets.map((item) => item.bucket.label)"
      :ticks="buckets.map((item) => item.bucket.tick)"
      :bars="bars"
      :line="line"
      :line-max="lineMax"
      :left-format="compactDollars"
      :right-format="rightFormat"
      :tooltip="tooltip"
      :markers="markers"
      :partial-last="partialLast"
      :height="236"
    />
  </UiCard>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { AccountRole } from '@/desk'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import UiCard from '@/components/ui/UiCard.vue'
import { niceMax, type ChartSeries, type TooltipRow } from '@/charts'
import { FEE_COLOR, centsText, ledgerTypeView, signedDollars, type LedgerBucket } from '@/components/admin/ledger/ledgerModel'
import { compactDollars } from '@/money'
import { SUCCESS_STRONG } from '@/palette'

const BALANCE_COLOR = '#191e3a'

const props = defineProps<{
  buckets: LedgerBucket[]
  scope: AccountRole | ''
  periodTitle: string
  byHour: boolean
  partialLast: boolean
}>()

const buyerScope = computed(() => props.scope === 'buyer')
const mainType = computed(() => ledgerTypeView(buyerScope.value ? 'buyer_credit' : 'charge'))
const withBalance = computed(() => props.buckets.some((item) => item.balance !== null))
const withPayouts = computed(() => props.scope === '' && !withBalance.value)

const bars = computed((): ChartSeries[] => [
  { label: 'Platform fee', color: FEE_COLOR, values: props.buckets.map((item) => item.fee / 100) },
  {
    label: mainType.value.plural,
    color: mainType.value.color,
    values: props.buckets.map((item) => (buyerScope.value ? item.buyer_credit : Math.max(0, item.charge - item.fee)) / 100),
  },
])

const line = computed((): ChartSeries | null => {
  if (withBalance.value) return { label: 'Balance', color: BALANCE_COLOR, values: props.buckets.map((item) => (item.balance ?? 0) / 100) }
  if (withPayouts.value) return { label: 'Paid to affiliates', color: ledgerTypeView('buyer_credit').color, values: props.buckets.map((item) => item.buyer_credit / 100) }
  return null
})

const lineMax = computed(() => {
  if (!withPayouts.value) return null
  return niceMax(Math.max(0, ...props.buckets.map((item) => item.charge / 100)))
})

const rightFormat = computed(() => (withPayouts.value ? () => '' : compactDollars))

const markers = computed(() => props.buckets
  .map((item, index) => ({ index, color: SUCCESS_STRONG, amount: item.deposit }))
  .filter((item) => item.amount > 0))

const legend = computed(() => [
  { label: mainType.value.plural, color: mainType.value.color },
  { label: 'Platform fee', color: FEE_COLOR },
  ...(line.value ? [{ label: line.value.label, color: line.value.color, line: true }] : []),
  ...(markers.value.length ? [{ label: 'Top-ups', color: SUCCESS_STRONG }] : []),
])

const subtitle = computed(() => {
  const unit = props.byHour ? 'by hour' : 'by day'
  const bars = buyerScope.value
    ? 'bars are the value of leads, green is the platform fee kept before payouts'
    : 'bars are what partners paid, green is the platform fee on the leads paid out'
  const extra = withBalance.value ? ', the line is the balance' : withPayouts.value ? ', the line is what affiliates got' : ''
  return `${props.periodTitle}, ${unit} · ${bars}${extra}`
})

function tooltip(index: number): TooltipRow[] {
  const item = props.buckets[index]
  if (!item) return []
  const rows: TooltipRow[] = []
  if (props.scope !== 'buyer') rows.push({ label: 'Partner charges', value: centsText(item.charge), color: ledgerTypeView('charge').color })
  rows.push({ label: 'Platform fee', value: centsText(item.fee), color: FEE_COLOR })
  if (props.scope !== 'partner') rows.push({ label: 'Paid to affiliates', value: centsText(item.buyer_credit), color: ledgerTypeView('buyer_credit').color })
  if (item.deposit) rows.push({ label: 'Top-ups', value: centsText(item.deposit), color: SUCCESS_STRONG })
  if (item.withdrawal) rows.push({ label: 'Withdrawals', value: centsText(item.withdrawal), color: ledgerTypeView('withdrawal').color })
  if (item.adjustment) rows.push({ label: 'Adjustments', value: signedDollars(item.adjustment), color: ledgerTypeView('adjustment').color })
  if (item.balance !== null) rows.push({ label: 'Balance', value: centsText(item.balance), color: BALANCE_COLOR })
  return rows
}
</script>
