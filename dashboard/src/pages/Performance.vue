<template>
  <div class="performance">
    <div class="page-head">
      <div>
        <h1>Performance</h1>
        <p>{{ isBuyer ? 'Your leads by country: what was sold, what partners decided and what you were paid.' : 'Organization leads by country: partner sales and platform profit.' }}</p>
      </div>
      <div class="performance__actions">
        <PeriodPicker v-model="choice" :now="now" />
        <UiButton variant="outline" icon="mdi-download" :disabled="rows.length === 0" @click="exportCsv">Export CSV</UiButton>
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
      />
    </StatGrid>

    <UiTableCard :title="`Countries · ${period.title}`">
      <UiDataTable
        :headers="headers"
        :items="rows"
        :loading="loading"
        items-per-page="-1"
        hide-default-footer
        item-value="country"
        hover
      >
        <template #item.country="{ item }">
          <CountryPick :code="item.country" />
        </template>
        <template #item.soldRate="{ item }">{{ percent(item.soldRate) }}</template>
        <template #item.cr="{ item }">
          <b v-if="item.decided">{{ percent(item.cr) }}</b>
          <span v-else class="performance__muted">—</span>
        </template>
        <template #item.paid="{ item }"><b class="performance__paid">{{ dollars(item.paid) }}</b></template>
        <template #item.waitingMoney="{ item }">
          <span :class="{ performance__muted: !item.waitingMoney }">{{ item.waitingMoney ? dollars(item.waitingMoney) : '—' }}</span>
        </template>
        <template #item.epl="{ item }">{{ dollars(item.epl) }}</template>
        <template #item.partnerSales="{ item }">{{ dollars(item.partnerSales) }}</template>
        <template #item.profit="{ item }">{{ dollars(item.profit) }}</template>
        <template #item.epp="{ item }">{{ dollars(item.epp) }}</template>
        <template #no-data>
          <UiEmpty
            icon="mdi-chart-box-outline"
            title="No leads for this period"
            :text="isBuyer ? 'Send leads through the API and they show up here by country.' : 'Leads of the organization show up here by country.'"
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
import { computed, onMounted, ref } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import CountryPick from '@/components/CountryPick.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { countryName } from '@/countries'
import { dollars } from '@/money'
import { choicePeriodOf, percent } from '@/purchases'
import { useLeadStore, type CabinetLead } from '@/stores/leads'
import { useSessionStore } from '@/stores/session'
import { countsTowardMoney, isSoldStatus, platformFeeCents, supplyTotalsOf } from '@/supply'
import { cellToString, exportTableCsv } from '@/tableCsvExport'
import { prepareTableHeaders } from '@/tableHeaders'

interface PerformanceRow {
  country: string
  leads: number
  sold: number
  soldRate: number
  approved: number
  rejected: number
  waiting: number
  decided: number
  cr: number
  paid: number
  waitingMoney: number
  epl: number
  partnerSales: number
  profit: number
  epp: number
}

interface Card {
  label: string
  icon: string
  value: string
  note: string
  hint: string
  tone: 'primary' | 'success' | 'warning' | 'info'
  to: RouteLocationRaw | null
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
const loading = computed(() => !ready.value)
const period = computed(() => choicePeriodOf(choice.value, now.value))
const markup = computed(() => session.payload?.user?.organization?.markupPercent ?? 10)

const inPeriod = computed(() => leadStore.counted.filter((lead) => {
  const at = Date.parse(lead.createdAt)
  return at >= period.value.from && at < period.value.to
}))

function rowOf(country: string, leads: CabinetLead[]): PerformanceRow {
  const supply = supplyTotalsOf(leads, markup.value)
  let partnerSales = 0
  let profit = 0
  let waitingOnly = 0
  for (const lead of leads) {
    if (isSoldStatus(lead.status ?? '')) waitingOnly += 1
    if (countsTowardMoney(lead.status ?? '')) {
      partnerSales += lead.priceCents / 100
      profit += platformFeeCents(lead.priceCents, markup.value, lead.platformFeeCents) / 100
    }
  }
  const decided = supply.approved + supply.rejected + waitingOnly
  const paid = supply.earnedCents / 100
  return {
    country,
    leads: supply.leads,
    sold: supply.sold,
    soldRate: supply.soldRate,
    approved: supply.approved,
    rejected: supply.rejected,
    waiting: supply.waiting,
    decided,
    cr: decided ? supply.approved / decided : 0,
    paid,
    waitingMoney: supply.waitingCents / 100,
    epl: supply.leads ? paid / supply.leads : 0,
    partnerSales,
    profit,
    epp: supply.leads ? profit / supply.leads : 0,
  }
}

const rows = computed((): PerformanceRow[] => {
  const grouped = new Map<string, CabinetLead[]>()
  for (const lead of inPeriod.value) {
    const country = lead.country || '—'
    grouped.set(country, [...(grouped.get(country) ?? []), lead])
  }
  return [...grouped.entries()]
    .map(([country, leads]) => rowOf(country, leads))
    .sort((left, right) => (isBuyer.value ? right.paid - left.paid : right.leads - left.leads) || right.leads - left.leads)
})

const total = computed(() => rowOf('', inPeriod.value))

const cards = computed((): Card[] => {
  const sum = total.value
  if (isAdmin.value) {
    return [
      { label: 'Leads', icon: 'mdi-account-multiple-outline', value: sum.leads.toLocaleString('en-US'), note: period.value.title, hint: '', tone: 'primary', to: '/leads' },
      { label: 'Sold to partners', icon: 'mdi-handshake-outline', value: sum.sold.toLocaleString('en-US'), note: `${percent(sum.soldRate)} of the leads`, hint: '', tone: 'info', to: null },
      { label: 'Partner sales', icon: 'mdi-cash-multiple', value: dollars(sum.partnerSales), note: 'Catalog prices of billable leads', hint: '', tone: 'success', to: null },
      { label: 'Platform profit', icon: 'mdi-percent-outline', value: dollars(sum.profit), note: 'Fee on the buyer side', hint: '', tone: 'primary', to: null },
    ]
  }
  return [
    { label: 'Leads sent', icon: 'mdi-send-outline', value: sum.leads.toLocaleString('en-US'), note: period.value.title, hint: 'Leads you sent, test leads not counted', tone: 'primary', to: '/leads' },
    { label: 'Sold to partners', icon: 'mdi-handshake-outline', value: sum.sold.toLocaleString('en-US'), note: `${percent(sum.soldRate)} of your leads`, hint: 'Leads matched to a partner order', tone: 'info', to: null },
    { label: 'Paid for these leads', icon: 'mdi-cash-check', value: dollars(sum.paid), note: 'CPL on delivery, CPA on approval', hint: 'Paid so far for the leads sent in the period, catalog price minus the platform fee', tone: 'success', to: { path: '/transactions', query: { type: 'payout' } } },
    { label: 'Awaiting partners', icon: 'mdi-timer-sand', value: dollars(sum.waitingMoney), note: `${sum.waiting.toLocaleString('en-US')} CPA leads to decide`, hint: 'You are paid for these CPA leads once the partner approves them', tone: 'warning', to: null },
  ]
})

const buyerHeaders = prepareTableHeaders(
  [
    { title: 'Country', key: 'country' },
    { title: 'Leads', key: 'leads', align: 'end' as const },
    { title: 'Sold', key: 'sold', align: 'end' as const },
    { title: 'Sold %', key: 'soldRate', align: 'end' as const },
    { title: 'Approved', key: 'approved', align: 'end' as const },
    { title: 'Rejected', key: 'rejected', align: 'end' as const },
    { title: 'Waiting', key: 'waiting', align: 'end' as const },
    { title: 'CR', key: 'cr', align: 'end' as const },
    { title: 'Paid', key: 'paid', align: 'end' as const },
    { title: 'Waiting $', key: 'waitingMoney', align: 'end' as const },
    { title: 'EPL', key: 'epl', align: 'end' as const },
  ],
  { country: 120, leads: 72, sold: 64, soldRate: 72, approved: 84, rejected: 80, waiting: 72, cr: 64, paid: 110, waitingMoney: 104, epl: 80 },
)

const adminHeaders = prepareTableHeaders(
  [
    { title: 'Country', key: 'country' },
    { title: 'Leads', key: 'leads', align: 'end' as const },
    { title: 'Sold', key: 'sold', align: 'end' as const },
    { title: 'Approved', key: 'approved', align: 'end' as const },
    { title: 'Rejected', key: 'rejected', align: 'end' as const },
    { title: 'CR', key: 'cr', align: 'end' as const },
    { title: 'Partner sales', key: 'partnerSales', align: 'end' as const },
    { title: 'Platform profit', key: 'profit', align: 'end' as const },
    { title: 'EPP', key: 'epp', align: 'end' as const },
  ],
  { country: 120, leads: 80, sold: 72, approved: 88, rejected: 88, cr: 72, partnerSales: 120, profit: 120, epp: 88 },
)

const headers = computed(() => (isAdmin.value ? adminHeaders : buyerHeaders))

function exportCsv(): void {
  exportTableCsv('performance.csv', headers.value, rows.value, exportCell)
}

function exportCell(key: string, item: PerformanceRow): string {
  switch (key) {
    case 'country':
      return countryName(item.country)
    case 'soldRate':
    case 'cr':
      return percent(item[key])
    case 'paid':
    case 'waitingMoney':
    case 'epl':
    case 'partnerSales':
    case 'profit':
    case 'epp':
      return dollars(item[key])
    default:
      return cellToString(item[key as keyof PerformanceRow])
  }
}

onMounted(() => {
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
</style>
