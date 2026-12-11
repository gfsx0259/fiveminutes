<template>
  <StatGrid :count="5" :min="mobile ? 150 : 0" class="accounts-figures" :class="{ 'accounts-figures--dense': mobile }">
    <StatCard
      :icon="ROLE_COPY[role].icon"
      :label="`All ${ROLE_COPY[role].title.toLowerCase()}`"
      :value="`${count(active)} active`"
      :note="allNote"
      :pressed="quick === ''"
      @click="emit('pick', '')"
    />
    <StatCard
      v-if="role === 'all'"
      icon="mdi-alert-circle-outline"
      label="Need attention"
      hint="Companies with a problem to fix: low balance, failing CRM, silent traffic"
      :value="count(attention.length)"
      :note="attention.length ? namesOf(attention) : 'Nothing needs fixing'"
      tone="danger"
      :quiet="attention.length === 0"
      :pressed="quick === 'attention'"
      @click="toggle('attention')"
    />
    <template v-else-if="role === 'partner'">
      <StatCard
        icon="mdi-wallet-outline"
        label="Low balance"
        hint="Active partners whose balance lasts less than a day at their 7-day average spend"
        :value="count(lowBalance.length)"
        :note="lowBalance.length ? namesOf(lowBalance) : 'Every partner has a day of money or more'"
        tone="danger"
        :quiet="lowBalance.length === 0"
        :pressed="quick === 'low-balance'"
        @click="toggle('low-balance')"
      />
      <StatCard
        icon="mdi-lan-disconnect"
        label="CRM failing"
        hint="The partner CRM answers with errors, leads are not delivered"
        :value="count(failing.length)"
        :note="failing.length ? failingNote : 'All CRMs accept leads'"
        tone="danger"
        :quiet="failing.length === 0"
        :pressed="quick === 'crm-failing'"
        @click="toggle('crm-failing')"
      />
    </template>
    <StatCard
      v-else
      icon="mdi-timer-sand"
      label="Silent over 24 h"
      hint="Active affiliates that sent no lead in the last 24 hours"
      :value="count(silent.length)"
      :note="silent.length ? namesOf(silent) : 'Every active affiliate sent leads today'"
      tone="warning"
      :quiet="silent.length === 0"
      :pressed="quick === 'silent'"
      @click="toggle('silent')"
    />
    <StatCard
      icon="mdi-shield-alert-outline"
      label="High risk"
      hint="Risk score 60% or more. A hint for the manager, never an automatic block."
      :value="count(risky.length)"
      :note="risky.length ? namesOf(risky) : 'No company looks risky'"
      tone="warning"
      :quiet="risky.length === 0"
      :pressed="quick === 'high-risk'"
      @click="toggle('high-risk')"
    />
    <template v-if="role === 'buyer'">
      <StatCard
        icon="mdi-account-multiple-plus-outline"
        label="Leads received"
        :hint="`Leads affiliates sent, ${period.title.toLowerCase()}`"
        :value="count(affiliate.leads)"
        :note="`${rateText(affiliate.leads ? affiliate.sold / affiliate.leads : null)} sold`"
        tone="info"
      >
        <template #delta><DeltaChip :current="affiliate.leads" :previous="affiliatePrevious.leads" /></template>
      </StatCard>
      <StatCard
        icon="mdi-cash-plus"
        label="Paid to affiliates"
        :hint="`What affiliates earned for their leads, ${period.title.toLowerCase()}. The platform fee is already taken out.`"
        :value="wholeDollars(affiliate.moneyCents / 100)"
        :note="`Fee kept ${wholeDollars(affiliate.feeCents / 100)}`"
        tone="success"
      >
        <template #delta><DeltaChip :current="affiliate.moneyCents" :previous="affiliatePrevious.moneyCents" good="none" :format="(value) => wholeDollars(value / 100)" /></template>
      </StatCard>
    </template>
    <StatCard
      v-if="role !== 'buyer'"
      icon="mdi-cash-minus"
      label="Partner spend"
      :hint="`What partners paid for leads, ${period.title.toLowerCase()}. CPA leads are charged when sold, before the decision.`"
      :value="wholeDollars(partner.moneyCents / 100)"
      :note="role === 'partner' ? `Fee ${wholeDollars(partner.feeCents / 100)}` : `${count(partner.leads)} leads bought`"
      tone="info"
    >
      <template #delta><DeltaChip :current="partner.moneyCents" :previous="partnerPrevious.moneyCents" good="up" :format="(value) => wholeDollars(value / 100)" /></template>
    </StatCard>
    <StatCard
      v-if="role === 'all'"
      icon="mdi-cash-plus"
      label="Paid to affiliates"
      :hint="`What affiliates earned for their leads, ${period.title.toLowerCase()}. The platform fee is already taken out.`"
      :value="wholeDollars(affiliate.moneyCents / 100)"
      :note="`${count(affiliate.leads)} leads · fee kept ${wholeDollars(affiliate.feeCents / 100)}`"
      tone="success"
    >
      <template #delta><DeltaChip :current="affiliate.moneyCents" :previous="affiliatePrevious.moneyCents" good="none" :format="(value) => wholeDollars(value / 100)" /></template>
    </StatCard>
  </StatGrid>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { roleDays, totalsOf, type DeskTotals } from '@/desk'
import DeltaChip from '@/components/DeltaChip.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import { count, rateText, ROLE_COPY, type AccountRow, type ListType, type QuickFilter } from '@/components/admin/accounts/accountFacts'
import { wholeDollars } from '@/money'
import type { Period } from '@/purchases'
import { useDeskStore } from '@/stores/desk'
import { useViewport } from '@/viewport'

const props = defineProps<{
  role: ListType
  rows: AccountRow[]
  quick: QuickFilter
  period: Period
}>()

const emit = defineEmits<{
  pick: [quick: QuickFilter]
}>()

const desk = useDeskStore()
const { mobile } = useViewport()

const active = computed(() => props.rows.filter((row) => row.status === 'active').length)
const paused = computed(() => props.rows.filter((row) => row.status === 'paused').length)
const blocked = computed(() => props.rows.filter((row) => row.status === 'blocked').length)
const invited = computed(() => props.rows.filter((row) => row.status === 'invited').length)
const lowBalance = computed(() => props.rows.filter((row) => row.problems.some((problem) => problem.key === 'low-balance')))
const failing = computed(() => props.rows.filter((row) => row.crmState === 'failing'))
const silent = computed(() => props.rows.filter((row) => row.problems.some((problem) => problem.key === 'silent')))

const attention = computed(() => props.rows.filter((row) => row.attention > 0))
const risky = computed(() => props.rows.filter((row) => row.risk.level === 'high'))

const allNote = computed(() => {
  const parts = [`${count(props.rows.length)} in total`]
  if (invited.value) parts.push(`${count(invited.value)} invited`)
  if (paused.value) parts.push(`${count(paused.value)} paused`)
  if (blocked.value) parts.push(`${count(blocked.value)} blocked`)
  return parts.join(' · ')
})

const failingNote = computed(() => {
  const missed = failing.value.reduce((sum, row) => sum + row.notDelivered, 0)
  return `${count(missed)} ${missed === 1 ? 'lead' : 'leads'} not delivered in 24\u00a0h`
})

const partner = computed((): DeskTotals => totalsOf(roleDays(desk.world, 'partner', props.period.from, props.period.to)))
const partnerPrevious = computed((): DeskTotals => totalsOf(roleDays(desk.world, 'partner', props.period.previousFrom, props.period.previousTo)))
const affiliate = computed((): DeskTotals => totalsOf(roleDays(desk.world, 'buyer', props.period.from, props.period.to)))
const affiliatePrevious = computed((): DeskTotals => totalsOf(roleDays(desk.world, 'buyer', props.period.previousFrom, props.period.previousTo)))

function namesOf(rows: AccountRow[]): string {
  const names = rows.slice(0, 2).map((row) => row.name)
  return rows.length > 2 ? `${names.join(', ')} +${rows.length - 2}` : names.join(', ')
}

function toggle(key: QuickFilter): void {
  const pressed = props.quick === key
  emit('pick', pressed ? '' : key)
}
</script>

<style scoped>
.accounts-figures {
  margin-bottom: 16px;
}

.accounts-figures--dense :deep(.stat-card) {
  gap: 0;
  min-height: 0;
  padding: 14px;
}

.accounts-figures--dense :deep(.stat-grid) {
  grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
}

.accounts-figures--dense :deep(.stat-card:last-child) {
  grid-column: 1 / -1;
}

.accounts-figures--dense :deep(.stat-card__icon) {
  display: none;
}

.accounts-figures--dense :deep(.stat-card__label) {
  font-size: 13px;
}

.accounts-figures--dense :deep(.stat-card__value) {
  font-size: 21px;
}

.accounts-figures--dense :deep(.stat-card__foot) {
  font-size: 12px;
}
</style>
