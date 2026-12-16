<template>
  <div class="performance">
    <div class="page-head">
      <div>
        <h1>Performance</h1>
        <p>{{ lead }}</p>
      </div>
      <div class="performance__actions">
        <PeriodPicker v-model="choice" :now="now" />
        <UiButton variant="outline" icon="mdi-download" :disabled="lines.length === 0" @click="exportCsv">Export CSV</UiButton>
      </div>
    </div>

    <StatGrid :count="cards.length" class="performance__figures">
      <StatCard
        v-for="card in cards"
        :key="card.label"
        :icon="card.icon"
        :label="card.label"
        :value="card.value"
        :note="card.note"
        :hint="card.hint"
        :tone="card.tone"
        :loading="loading"
        :to="card.to"
      >
        <template v-if="card.current !== null" #delta>
          <DeltaChip :current="card.current" :previous="card.previous" :good="card.good" />
        </template>
      </StatCard>
    </StatGrid>

    <div class="performance__switches">
      <UiSegmented v-if="isAdmin" v-model="side" variant="tabs" aria-label="Side" :items="sideItems" />
      <div class="performance__group">
        <span>Group by</span>
        <UiSegmented v-model="group" aria-label="Group by" :items="groupItems" />
      </div>
    </div>

    <UiBanner v-if="error" tone="danger" title="The report did not load" :text="error" class="performance__error">
      <UiButton size="sm" variant="outline" @click="reload">Retry</UiButton>
    </UiBanner>

    <UiTableCard :title="`${groupTitle} · ${period.title}`">
      <UiDataTable
        :headers="headers"
        :items="lines"
        :loading="loading"
        items-per-page="-1"
        hide-default-footer
        item-value="key"
        hover
      >
        <template #item.label="{ item }">
          <CountryPick v-if="group === 'country' && item.key" :code="item.key" />
          <RouterLink v-else-if="group === 'company' && item.key" class="performance__link" :to="{ path: '/companies', query: { account: item.key } }">{{ item.label }}</RouterLink>
          <span v-else-if="group === 'vertical' && item.key">{{ verticalLabel(item.key) }}</span>
          <span v-else>{{ item.label }}</span>
        </template>
        <template #item.leads="{ item }">
          <span class="performance__figure">{{ item.leads.toLocaleString('en-US') }}<DeltaChip :current="item.leads" :previous="item.previousLeads" /></span>
        </template>
        <template #item.soldRate="{ item }">{{ percent(item.leads ? item.sold / item.leads : 0) }}</template>
        <template #item.cr="{ item }">
          <b v-if="item.decided">{{ percent(item.cr) }}</b>
          <span v-else class="performance__muted">—</span>
        </template>
        <template #item.money="{ item }">
          <span class="performance__figure"><b :class="{ 'performance__paid': side === 'buyer' || isBuyer }">{{ dollars(item.moneyCents / 100) }}</b><DeltaChip :current="item.moneyCents" :previous="item.previousMoneyCents" :format="(value) => dollars(value / 100)" /></span>
        </template>
        <template #item.waitingMoney="{ item }">
          <span :class="{ performance__muted: !item.waitingCents }">{{ item.waitingCents ? dollars(item.waitingCents / 100) : '—' }}</span>
        </template>
        <template #item.epl="{ item }">{{ dollars(item.leads ? item.moneyCents / 100 / item.leads : 0) }}</template>
        <template #item.fee="{ item }">
          <span class="performance__figure"><b>{{ dollars(item.feeCents / 100) }}</b><DeltaChip :current="item.feeCents" :previous="item.previousFeeCents" :format="(value) => dollars(value / 100)" /></span>
        </template>
        <template #no-data>
          <UiEmpty
            icon="mdi-chart-box-outline"
            title="No leads for this period"
            :text="isBuyer ? 'Send leads through the API and they show up here.' : 'Leads of the organization show up here once they come in.'"
            compact
            plain
          >
            <UiButton v-if="isBuyer" variant="outline" icon="mdi-code-json" @click="router.push('/integration')">Open Integration</UiButton>
          </UiEmpty>
        </template>
      </UiDataTable>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import CountryPick from '@/components/CountryPick.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { AFFILIATE_GROUPS, affiliateRows, fetchReport, REPORT_GROUPS, reportLines, totalOf, type ReportGroup, type ReportLine, type ReportRow, type ReportSide } from '@/adminReport'
import { verticalLabel } from '@/marketOptions'
import { dollars } from '@/money'
import { choicePeriodOf, percent } from '@/purchases'
import { useLeadStore } from '@/stores/leads'
import { useSessionStore } from '@/stores/session'
import { cellToString, exportTableCsv } from '@/tableCsvExport'
import { prepareTableHeaders } from '@/tableHeaders'

interface Card {
  label: string
  icon: string
  value: string
  note: string
  hint: string
  tone: 'primary' | 'success' | 'warning' | 'info'
  to: RouteLocationRaw | null
  current: number | null
  previous: number
  good: 'up' | 'down' | 'none'
}

interface Sides {
  partner: ReportRow[]
  buyer: ReportRow[]
}

const router = useRouter()
const session = useSessionStore()
const leadStore = useLeadStore()
const role = computed(() => session.payload?.user?.role ?? '')
const isBuyer = computed(() => role.value === 'buyer')
const isAdmin = computed(() => role.value === 'admin')

if (role.value === 'partner') {
  void router.replace('/reports')
}

const choice = usePeriodChoice()
const now = ref(Date.now())
const ready = ref(leadStore.leads.length > 0)
const reported = ref(false)
const error = ref('')
const loading = computed(() => (isAdmin.value ? !reported.value : !ready.value))
const period = computed(() => choicePeriodOf(choice.value, now.value))
const markup = computed(() => session.payload?.user?.organization?.markupPercent ?? 10)
const group = ref<ReportGroup>('country')
const side = ref<ReportSide>('partner')
const sideItems = [
  { title: 'Partners buy', value: 'partner' },
  { title: 'Affiliates earn', value: 'buyer' },
]
const groupItems = computed(() => (isAdmin.value ? REPORT_GROUPS : AFFILIATE_GROUPS))
const groupTitle = computed(() => REPORT_GROUPS.find((item) => item.value === group.value)?.title ?? '')

const current = ref<Sides>({ partner: [], buyer: [] })
const previous = ref<Sides>({ partner: [], buyer: [] })
let loadId = 0

async function loadReport(): Promise<void> {
  const id = ++loadId
  error.value = ''
  try {
    const { from, to, previousFrom, previousTo } = period.value
    const [nowPartner, nowBuyer, beforePartner, beforeBuyer] = await Promise.all([
      fetchReport(group.value, 'partner', from, to),
      fetchReport(group.value, 'buyer', from, to),
      fetchReport(group.value, 'partner', previousFrom, previousTo),
      fetchReport(group.value, 'buyer', previousFrom, previousTo),
    ])
    if (id !== loadId) return
    current.value = { partner: nowPartner, buyer: nowBuyer }
    previous.value = { partner: beforePartner, buyer: beforeBuyer }
  } catch (failure) {
    if (id !== loadId) return
    error.value = failure instanceof Error ? failure.message : 'Failed to load the report'
  } finally {
    if (id === loadId) reported.value = true
  }
}

function reload(): void {
  if (isAdmin.value) {
    void loadReport()
  } else {
    void leadStore.load().finally(() => { ready.value = true })
  }
}

function leadsIn(from: number, to: number) {
  return leadStore.counted.filter((lead) => {
    const at = Date.parse(lead.createdAt)
    return at >= from && at < to
  })
}

const affiliateNow = computed(() => affiliateRows(leadsIn(period.value.from, period.value.to), group.value, markup.value))
const affiliateBefore = computed(() => affiliateRows(leadsIn(period.value.previousFrom, period.value.previousTo), group.value, markup.value))

const shownSide = computed((): ReportSide => (isAdmin.value ? side.value : 'buyer'))
const currentRows = computed(() => (isAdmin.value ? current.value[shownSide.value] : affiliateNow.value))
const previousRows = computed(() => (isAdmin.value ? previous.value[shownSide.value] : affiliateBefore.value))
const lines = computed((): ReportLine[] => reportLines(currentRows.value, previousRows.value, shownSide.value))

const lead = computed(() => {
  if (isBuyer.value) return 'Your leads: what was sold, what partners decided and what you were paid, against the previous period.'
  return 'Organization leads by the grouping you choose, against the previous period. Platform profit counts only leads that were paid out.'
})

const cards = computed((): Card[] => {
  if (isAdmin.value) {
    const affiliates = totalOf(current.value.buyer)
    const affiliatesBefore = totalOf(previous.value.buyer)
    const partners = totalOf(current.value.partner)
    const partnersBefore = totalOf(previous.value.partner)
    return [
      { label: 'Leads sent', icon: 'mdi-account-multiple-outline', value: affiliates.leads.toLocaleString('en-US'), note: period.value.title, hint: 'Leads from affiliates, test leads not counted', tone: 'primary', to: '/leads', current: affiliates.leads, previous: affiliatesBefore.leads, good: 'up' },
      { label: 'Sold to partners', icon: 'mdi-handshake-outline', value: affiliates.sold.toLocaleString('en-US'), note: `${percent(affiliates.leads ? affiliates.sold / affiliates.leads : 0)} of the leads`, hint: '', tone: 'info', to: null, current: affiliates.sold, previous: affiliatesBefore.sold, good: 'up' },
      { label: 'Partner spend', icon: 'mdi-cash-multiple', value: dollars(partners.spendCents / 100), note: 'Catalog prices charged to partners', hint: 'A rejected CPA lead stays charged', tone: 'success', to: null, current: partners.spendCents, previous: partnersBefore.spendCents, good: 'up' },
      { label: 'Platform profit', icon: 'mdi-percent-outline', value: dollars(affiliates.feeCents / 100), note: 'Fee on paid leads only', hint: 'Delivered CPL and approved CPA leads. Waiting and rejected CPA leads earn nothing yet.', tone: 'primary', to: null, current: affiliates.feeCents, previous: affiliatesBefore.feeCents, good: 'up' },
    ]
  }
  const sum = totalOf(affiliateNow.value)
  const before = totalOf(affiliateBefore.value)
  return [
    { label: 'Leads sent', icon: 'mdi-send-outline', value: sum.leads.toLocaleString('en-US'), note: period.value.title, hint: 'Leads you sent, test leads not counted', tone: 'primary', to: '/leads', current: sum.leads, previous: before.leads, good: 'up' },
    { label: 'Sold to partners', icon: 'mdi-handshake-outline', value: sum.sold.toLocaleString('en-US'), note: `${percent(sum.leads ? sum.sold / sum.leads : 0)} of your leads`, hint: 'Leads matched to a partner order', tone: 'info', to: null, current: sum.sold, previous: before.sold, good: 'up' },
    { label: 'Paid for these leads', icon: 'mdi-cash-check', value: dollars(sum.earnedCents / 100), note: 'CPL on delivery, CPA on approval', hint: 'Paid so far for the leads sent in the period, the price minus the platform fee', tone: 'success', to: { path: '/transactions', query: { type: 'payout' } }, current: sum.earnedCents, previous: before.earnedCents, good: 'up' },
    { label: 'Awaiting partners', icon: 'mdi-timer-sand', value: dollars(sum.waitingCents / 100), note: `${sum.waiting.toLocaleString('en-US')} CPA leads to decide`, hint: 'You are paid for these CPA leads once the partner approves them', tone: 'warning', to: null, current: null, previous: 0, good: 'none' },
  ]
})

const headers = computed(() => {
  const label = { title: groupTitle.value, key: 'label' }
  const end = 'end' as const
  const rows = [
    label,
    { title: isBuyer.value || shownSide.value === 'buyer' ? 'Leads sent' : 'Leads bought', key: 'leads', align: end },
    { title: 'Sold', key: 'sold', align: end },
    ...(isBuyer.value ? [{ title: 'Sold %', key: 'soldRate', align: end }] : []),
    { title: 'Approved', key: 'approved', align: end },
    { title: 'Rejected', key: 'rejected', align: end },
    { title: 'Waiting', key: 'waiting', align: end },
    { title: 'CR', key: 'cr', align: end },
    { title: isBuyer.value ? 'Paid' : shownSide.value === 'partner' ? 'Partner spend' : 'Paid to affiliates', key: 'money', align: end },
    ...(isBuyer.value ? [{ title: 'Waiting $', key: 'waitingMoney', align: end }, { title: 'EPL', key: 'epl', align: end }] : []),
    ...(isAdmin.value && shownSide.value === 'buyer' ? [{ title: 'Platform profit', key: 'fee', align: end }] : []),
  ]
  return prepareTableHeaders(rows, { label: 150, leads: 140, sold: 72, soldRate: 76, approved: 88, rejected: 84, waiting: 80, cr: 68, money: 160, waitingMoney: 104, epl: 80, fee: 150 })
})

function exportCsv(): void {
  exportTableCsv('performance.csv', headers.value, lines.value, exportCell)
}

function exportCell(key: string, item: ReportLine): string {
  switch (key) {
    case 'soldRate':
      return percent(item.leads ? item.sold / item.leads : 0)
    case 'cr':
      return percent(item.cr)
    case 'money':
      return dollars(item.moneyCents / 100)
    case 'fee':
      return dollars(item.feeCents / 100)
    case 'waitingMoney':
      return dollars(item.waitingCents / 100)
    case 'epl':
      return dollars(item.leads ? item.moneyCents / 100 / item.leads : 0)
    default:
      return cellToString(item[key as keyof ReportLine])
  }
}

watch(
  () => [group.value, period.value.from, period.value.to] as const,
  () => {
    if (isAdmin.value) void loadReport()
  },
)

watch(isAdmin, (admin) => {
  if (!admin && !AFFILIATE_GROUPS.some((item) => item.value === group.value)) group.value = 'country'
})

onMounted(() => {
  if (isAdmin.value) {
    void loadReport()
    return
  }
  void leadStore.load().finally(() => { ready.value = true })
})
</script>

<style scoped>
.performance__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.performance__figures {
  margin-bottom: 16px;
}

.performance__muted {
  color: var(--lm-muted);
}

.performance__paid {
  color: var(--success-strong);
}

.performance__switches {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 12px 20px;
  justify-content: space-between;
  margin-bottom: 12px;
}

.performance__group {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.performance__group > span {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
}

.performance__figure {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  justify-content: flex-end;
}

.performance__link {
  color: var(--lm-primary-deep);
  font-weight: 600;
  text-decoration: none;
}

.performance__link:hover {
  text-decoration: underline;
}

.performance__error {
  margin-bottom: 12px;
}

@media (max-width: 640px) {
  .performance__group {
    align-items: flex-start;
    flex-direction: column;
    width: 100%;
  }
}
</style>
