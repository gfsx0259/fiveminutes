<template>
  <NextStep :account="account" :step="step" :note="fine" @action="emit('action', $event)" />

  <AccountProblems v-if="problems.length" :problems="problems" :fine="fine" @action="emit('action', $event)" />

  <StageStory :account="account" />

  <Decisions :account="account" />

  <div class="sheet-overview__signals">
    <section class="sheet-overview__block sheet-overview__card">
      <header class="sheet-overview__head">
        <div>
          <h3>Risk</h3>
          <p>Built from the history of this company</p>
        </div>
      </header>
      <RiskBlock :risk="row.risk" />
    </section>
    <section class="sheet-overview__block sheet-overview__card">
      <header class="sheet-overview__head">
        <div>
          <h3>Overlaps</h3>
          <p>Telegram, wallets, IP addresses and email domain shared with other companies</p>
        </div>
      </header>
      <OverlapsPanel :items="overlaps" />
    </section>
  </div>

  <AccountOnboarding v-if="account.status === 'invited'" :account="account" />

  <template v-else>
    <section class="sheet-overview__block">
      <header class="sheet-overview__head">
        <h3>{{ partner ? 'Buying' : 'Selling' }}</h3>
        <span class="sheet-overview__period"><UiSelect v-model="periodKey" :items="periodOptions" compact /></span>
      </header>
      <StatGrid :count="4" :min="138">
        <template v-if="partner">
          <StatCard dense label="Spend" :value="dollars(row.totals.moneyCents / 100)" :note="period.versus">
            <template #delta><DeltaChip :current="row.totals.moneyCents" :previous="previous.moneyCents" good="up" :format="(value) => wholeDollars(value / 100)" /></template>
          </StatCard>
          <StatCard dense label="Leads bought" :value="count(row.totals.leads)" :note="`${count(row.totals.cpl)} CPL · ${count(row.totals.cpa)} CPA`" />
          <StatCard dense label="Approved" hint="Approved CPA leads out of all decided ones" :value="rateText(row.approvalRate)" :note="`${count(row.totals.approved)} of ${count(row.totals.approved + row.totals.rejected)} decided`" />
          <StatCard dense label="Platform fee" :hint="`What the platform kept from this partner’s leads at ${feeLabel}`" :value="dollars(row.totals.feeCents / 100)" :note="feeLabel" />
        </template>
        <template v-else>
          <StatCard dense label="Earned" :value="dollars(row.totals.moneyCents / 100)" :note="period.versus">
            <template #delta><DeltaChip :current="row.totals.moneyCents" :previous="previous.moneyCents" good="up" :format="(value) => wholeDollars(value / 100)" /></template>
          </StatCard>
          <StatCard dense label="Leads sent" :value="count(row.totals.leads)" :note="`${count(row.totals.leads - row.totals.sold)} left unsold`" />
          <StatCard dense label="Sold" hint="Leads that went to a partner order or stock purchase" :value="rateText(row.soldRate)" :note="`${count(row.totals.sold)} leads`" />
          <StatCard dense label="Approved" hint="Approved CPA leads out of all decided ones" :value="rateText(row.approvalRate)" :note="`${count(row.totals.approved)} of ${count(row.totals.approved + row.totals.rejected)} decided`" />
        </template>
      </StatGrid>
    </section>

    <section class="sheet-overview__block sheet-overview__card">
      <header class="sheet-overview__head">
        <div>
          <h3>{{ partner ? 'Spend by day' : 'Earned by day' }}</h3>
          <p>{{ chartNote }}</p>
        </div>
        <ChartLegend :items="legend" />
      </header>
      <UiEmpty v-if="!chartHasData" icon="mdi-chart-bar" title="No leads in these days" text="Pick a longer period to see the trend." compact plain />
      <ComboChart
        v-else
        :labels="chart.map((item) => item.label)"
        :ticks="chart.map((item) => item.tick)"
        :bars="[{ label: partner ? 'Spend' : 'Earned', color: barColor, values: chart.map((item) => item.moneyCents / 100) }]"
        :line="{ label: 'Leads', color: lineColor, values: chart.map((item) => item.leads) }"
        :left-format="compactDollars"
        :tooltip="tooltip"
        :partial-last="true"
        :height="190"
      />
    </section>

    <div class="sheet-overview__pair">
      <section class="sheet-overview__block sheet-overview__card">
        <header class="sheet-overview__head">
          <div>
            <h3>Partner decisions</h3>
            <p>{{ partner ? 'On leads this partner bought' : 'On leads of this affiliate' }}, {{ period.title.toLowerCase() }}</p>
          </div>
        </header>
        <template v-if="decided > 0">
          <div class="sheet-overview__bar" role="img" :aria-label="decisionLabel">
            <span v-for="item in decisions" :key="item.label" :style="{ flexGrow: item.value, background: item.color }" />
          </div>
          <ul class="sheet-overview__legend">
            <li v-for="item in decisions" :key="item.label">
              <i :style="{ background: item.color }" />
              <span>{{ item.label }}</span>
              <b>{{ count(item.value) }}</b>
            </li>
          </ul>
        </template>
        <p v-else class="sheet-overview__none">No decisions in this period.</p>
      </section>

      <section class="sheet-overview__block sheet-overview__card">
        <header class="sheet-overview__head">
          <div>
            <h3>Markets</h3>
            <p>{{ partner ? 'What the partner buys' : 'What the affiliate sends' }}</p>
          </div>
        </header>
        <dl class="sheet-overview__markets">
          <div>
            <dt>Countries</dt>
            <dd>
              <span v-for="code in account.countries" :key="code" class="sheet-overview__tag"><CountryPick :code="code" label="name" :size="15" /></span>
              <span v-if="!account.countries.length" class="sheet-overview__none">Not set yet</span>
            </dd>
          </div>
          <div>
            <dt>Verticals</dt>
            <dd>
              <span v-for="vertical in account.verticals" :key="vertical" class="sheet-overview__tag">
                <v-icon :icon="verticalIcon(vertical.toLowerCase())" :color="verticalColor(vertical.toLowerCase())" size="15" />{{ vertical }}
              </span>
              <span v-if="!account.verticals.length" class="sheet-overview__none">Not set yet</span>
            </dd>
          </div>
          <div v-if="!partner">
            <dt>Traffic</dt>
            <dd>
              <span v-for="source in account.trafficSources" :key="source" class="sheet-overview__tag">
                <v-icon :icon="trafficIcon(source.toLowerCase())" :color="trafficColor(source.toLowerCase())" size="15" />{{ source }}
              </span>
              <span v-if="!account.trafficSources.length" class="sheet-overview__none">Not set yet</span>
            </dd>
          </div>
        </dl>
      </section>
    </div>

    <SheetCaps v-if="!partner" :account="account" />
  </template>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { daysOf, totalsOf, DEFAULT_MARKUP, type DemoAccount } from '@/adminDemo'
import AccountOnboarding from '@/components/admin/accounts/AccountOnboarding.vue'
import OverlapsPanel from '@/components/admin/accounts/OverlapsPanel.vue'
import RiskBlock from '@/components/admin/accounts/RiskBlock.vue'
import SheetCaps from '@/components/admin/accounts/SheetCaps.vue'
import AccountProblems from '@/components/admin/accounts/AccountProblems.vue'
import Decisions from '@/components/admin/accounts/Decisions.vue'
import NextStep from '@/components/admin/accounts/NextStep.vue'
import { nextStepOf } from '@/components/admin/accounts/accountStory'
import StageStory from '@/components/admin/accounts/StageStory.vue'
import { count, rateText, runwayText, since, uniqueOverlaps, type AccountAction, type AccountRow } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import CountryPick from '@/components/CountryPick.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import type { TooltipRow } from '@/charts'
import { usePeriodChoice } from '@/composables/usePeriod'
import { trafficColor, trafficIcon, verticalColor, verticalIcon } from '@/marketOptions'
import { compactDollars, dollars, wholeDollars } from '@/money'
import { SUCCESS_STRONG, YELLOW_STRONG } from '@/palette'
import { bucketsOf, periodItems, periodOf, type Period } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'


const props = defineProps<{
  account: DemoAccount
  row: AccountRow
  period: Period
}>()

const emit = defineEmits<{
  action: [action: AccountAction]
}>()

const demo = useAdminDemoStore()
const session = useSessionStore()
const choice = usePeriodChoice()
const now = useNow()

const partner = computed(() => props.account.role === 'partner')
const step = computed(() => nextStepOf(demo.world, props.account, now.value))
const problems = computed(() => props.row.problems.filter((problem) => problem.key !== step.value.covers))
const overlaps = computed(() => uniqueOverlaps(demo.world, props.account))
const barColor = computed(() => (partner.value ? '#5b45e8' : SUCCESS_STRONG))
const lineColor = computed(() => (partner.value ? '#1fb58f' : '#5b45e8'))
const legend = computed(() => [
  { label: partner.value ? 'Spend' : 'Earned', color: barColor.value },
  { label: 'Leads', color: lineColor.value, line: true },
])

const periodOptions = computed(() => [
  ...periodItems.map((item) => ({ title: item.title, value: item.value as string })),
  ...(choice.value.key === 'custom' ? [{ title: props.period.title, value: 'custom' }] : []),
])

const periodKey = computed({
  get: () => choice.value.key as string,
  set: (value: string) => {
    const key = periodItems.find((item) => item.value === value)?.value
    if (key) choice.value = { key, from: '', to: '' }
  },
})

const defaultMarkup = computed(() => session.payload?.user?.organization?.markupPercent ?? DEFAULT_MARKUP)
const feeLabel = computed(() => (props.account.markupPercent === null ? `default ${defaultMarkup.value}%` : `custom ${props.account.markupPercent}%`))

const previous = computed(() => totalsOf(daysOf(demo.world, props.period.previousFrom, props.period.previousTo, props.account.id)))

const chartPeriod = computed((): Period => (props.period.unit === 'hour' ? periodOf('30', now.value) : props.period))

const chart = computed(() => {
  const days = daysOf(demo.world, chartPeriod.value.from, chartPeriod.value.to, props.account.id)
  return bucketsOf(chartPeriod.value).map((bucket) => {
    const totals = totalsOf(days.filter((day) => day.day >= bucket.from && day.day < bucket.to))
    return { label: bucket.label, tick: bucket.tick, moneyCents: totals.moneyCents, leads: totals.leads }
  })
})

const chartHasData = computed(() => chart.value.some((item) => item.leads > 0))
const chartNote = computed(() => (props.period.unit === 'hour' ? 'Last 30 days, by day' : `${props.period.title}, by day`))

const decided = computed(() => props.row.totals.approved + props.row.totals.rejected + props.row.totals.waiting)

const decisions = computed(() => [
  { label: 'Approved', value: props.row.totals.approved, color: SUCCESS_STRONG },
  { label: 'Rejected', value: props.row.totals.rejected, color: '#c42f50' },
  { label: 'Waiting', value: props.row.totals.waiting, color: YELLOW_STRONG },
])

const decisionLabel = computed(() => decisions.value.map((item) => `${item.label} ${item.value}`).join(', '))

const fine = computed(() => {
  if (partner.value) {
    const parts = [props.row.runway === null ? 'Nothing to fix' : `The balance lasts ${runwayText(props.row.runway, false)}`]
    if (props.account.crm?.state === 'connected') parts.push(`the CRM (${props.account.crm.adapter}) accepts leads`)
    return `${parts.join(', ')}.`
  }
  return props.row.lastLeadAt === null ? 'Nothing to fix.' : `Sends leads, the last one came ${since(props.row.lastLeadAt, now.value)}.`
})

function tooltip(index: number): TooltipRow[] {
  const item = chart.value[index]
  if (!item) return []
  return [
    { label: partner.value ? 'Spend' : 'Earned', value: dollars(item.moneyCents / 100), color: barColor.value },
    { label: 'Leads', value: count(item.leads), color: lineColor.value },
  ]
}
</script>

<style scoped>
.sheet-overview__block {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
}

.sheet-overview__signals {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sheet-overview__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  padding: 14px 16px;
}

.sheet-overview__head {
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: space-between;
}

.sheet-overview__head h3 {
  color: var(--lm-foreground);
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-overview__head p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.sheet-overview__period {
  display: block;
  flex: 0 0 160px;
}

.sheet-overview__period :deep(.ui-select) {
  width: 100%;
}

.sheet-overview__pair {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.sheet-overview__bar {
  border-radius: 999px;
  display: flex;
  gap: 2px;
  height: 12px;
  overflow: hidden;
}

.sheet-overview__bar span {
  flex-basis: 0;
  min-width: 2px;
}

.sheet-overview__legend {
  display: flex;
  flex-direction: column;
  gap: 6px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-overview__legend li {
  align-items: center;
  display: flex;
  font-size: 13px;
  gap: 8px;
}

.sheet-overview__legend i {
  border-radius: 3px;
  flex: 0 0 10px;
  height: 10px;
}

.sheet-overview__legend span {
  color: var(--lm-muted);
  flex: 1;
}

.sheet-overview__legend b {
  font-variant-numeric: tabular-nums;
}

.sheet-overview__markets {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
}

.sheet-overview__markets dt {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  margin-bottom: 4px;
}

.sheet-overview__markets dd {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin: 0;
}

.sheet-overview__tag {
  align-items: center;
  background: #f8f7ff;
  border-radius: 8px;
  display: inline-flex;
  font-size: 12.5px;
  font-weight: 600;
  gap: 5px;
  padding: 4px 8px;
}

.sheet-overview__none {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

@container (max-width: 560px) {
  .sheet-overview__pair {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
