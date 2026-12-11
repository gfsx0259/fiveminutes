<template>
  <div class="transactions">
    <div class="page-head">
      <div>
        <h1>Transactions</h1>
        <p>{{ isBuyer ? 'Every movement of your wallet: lead payouts, top-ups and withdrawals.' : 'Every movement of your wallet: top-ups, lead charges and withdrawals.' }}</p>
      </div>
      <PeriodPicker v-model="choice" :now="now" />
    </div>

    <StatGrid :count="shownLines.length + 1" class="transactions__figures">
      <StatCard
        v-for="line in shownLines"
        :key="line.type.value"
        :icon="line.type.icon"
        :label="line.type.plural"
        :hint="line.type.note"
        :value="signedTotal(line.amount, line.type.incoming)"
        :note="countLabel(line.count)"
        :tone="toneOf(line.type.value)"
        :pressed="filterType === line.type.value"
        :quiet="line.count === 0"
        :loading="loading"
        @click="filterType = filterType === line.type.value ? '' : line.type.value"
      />
      <StatCard
        icon="mdi-wallet-outline"
        label="Balance"
        :value="dollars(flow.closing)"
        :note="closingNote"
        :hint="isBuyer ? 'What you can withdraw' : 'Open orders are not charged upfront. Each lead is charged when it arrives.'"
        main
        :loading="loading"
      />
    </StatGrid>

    <UiCard title="Money flow" :subtitle="chartSubtitle" class="transactions__chart">
      <template #actions>
        <ChartLegend :items="legend" />
      </template>
      <UiSkeleton v-if="loading" height="236px" radius="12px" />
      <ComboChart
        v-else
        :labels="flowBuckets.map((item) => item.bucket.label)"
        :ticks="flowBuckets.map((item) => item.bucket.tick)"
        :bars="chartTypes.map((type) => ({ label: type.plural, color: type.color, values: flowBuckets.map((item) => item.totals[type.value]) }))"
        :line="{ label: 'Balance', color: BALANCE_COLOR, values: flowBuckets.map((item) => item.balance) }"
        :left-format="compactDollars"
        :right-format="compactDollars"
        :tooltip="flowTooltip"
        :markers="topUpMarkers"
        :partial-last="partialLast"
        :height="236"
      />
    </UiCard>

    <UiTableCard :title="tableTitle">
      <template #actions>
        <UiSearch v-model="filterSearch" placeholder="Lead, email, LD-… or OR-…" class="transactions__search" />
        <UiSegmented v-model="view" :items="viewItems" />
        <UiFilterMenu :count="menuFilterCount" @reset="resetFilters">
          <UiLabeledField label="Type">
            <UiSelect v-model="filterTypeOrNull" :items="typeItems" placeholder="All types" empty-label="All types" clearable />
          </UiLabeledField>
          <UiLabeledField v-if="!isBuyer" label="Payment model">
            <UiSelect v-model="filterModel" :items="paymentModels" placeholder="Any model" empty-label="Any model" clearable />
          </UiLabeledField>
          <UiLabeledField label="Country">
            <CountryMultiSelect v-model="filterCountries" />
          </UiLabeledField>
        </UiFilterMenu>
        <TableCardToolbar
          :refresh-loading="wallet.loading"
          :export-disabled="filtered.length === 0 || !session.can('reports.export')"
          @refresh="refresh()"
          @export="exportCsv"
        />
      </template>
      <UiFilterChips :items="chips" @remove="removeChip" @clear="resetFilters" />
      <template v-if="mobile">
        <UiRowList :items="pagedRows" item-key="id" :loading="loading" clickable @pick="phonePick">
          <template #row="{ item }">
            <span class="tx-details__icon" :style="{ '--tone': entryTypeView(item.type).color }"><v-icon :icon="entryTypeView(item.type).icon" size="15" /></span>
            <span class="tx-phone__main">
              <strong>{{ item.group ? `${entryTypeView(item.type).plural} · ${item.group.count}` : item.leadUuid ? leadName(item) : entryTypeView(item.type).label }}</strong>
              <small>{{ item.group ? `${dayOnly(item.at)}, ${timeOf(item.group.from)}–${timeOf(item.group.from + HOUR)}` : stamp(item.at) }} · {{ item.group ? groupCountries(item.group.countries) : detailNote(item) }}</small>
            </span>
            <span class="tx-phone__money">
              <b class="tx-amount" :class="{ 'tx-amount--in': item.signed > 0 }">{{ signedDollars(item.signed) }}</b>
              <small>{{ dollars(item.balanceAfter) }}</small>
            </span>
          </template>
          <template #empty>
            <TableFilterEmpty
              noun="transactions"
              unit="transaction"
              :filtered="wallet.transactions.length > 0"
              empty-icon="mdi-swap-vertical"
              :empty-text="isBuyer ? 'Payouts for your leads and withdrawals show up here.' : 'Top-ups, lead charges and withdrawals show up here.'"
              filter-text="No transactions for this period and filters."
              @reset="resetFilters"
            />
          </template>
        </UiRowList>
        <UiTablePagination
          :page="page"
          :page-count="pageCount"
          :items-length="rows.length"
          :items-per-page="itemsPerPage"
          :items-per-page-options="[100, 200, 500]"
          @update:page="page = $event"
          @update:items-per-page="itemsPerPage = $event"
        />
      </template>
      <UiDataTable
        v-else
        v-model:page="page"
        v-model:items-per-page="itemsPerPage"
        v-model:sort-by="sortBy"
        class="transactions__table"
        :headers="headers"
        :items="rows"
        :loading="loading"
        :items-per-page-options="[100, 200, 500]"
        item-value="id"
        hover
        :cell-copy="view === 'lead'"
        :cell-copy-value="cellCopy"
        @click:row="onRow"
      >
        <template #item.at="{ item }">
          <span class="tx-date">{{ item.group ? `${dayOnly(item.at)}, ${timeOf(item.group.from)}–${timeOf(item.group.from + HOUR)}` : stamp(item.at) }}</span>
        </template>
        <template #item.details="{ item }">
          <span class="tx-details">
            <span class="tx-details__icon" :style="{ '--tone': entryTypeView(item.type).color }" :title="entryTypeView(item.type).label">
              <v-icon :icon="entryTypeView(item.type).icon" size="15" />
            </span>
            <span class="tx-details__text">
              <template v-if="item.group">
                <strong>{{ entryTypeView(item.type).plural }} · {{ item.group.count.toLocaleString('en-US') }} {{ item.group.count === 1 ? 'lead' : 'leads' }}</strong>
                <small>{{ groupCountries(item.group.countries) }} · open to see each lead</small>
              </template>
              <template v-else-if="item.leadUuid">
                <button type="button" class="tx-details__lead" @click.stop="openLead(item)">
                  <strong>{{ leadName(item) }}</strong>
                  <span>{{ leadDisplayId(item.leadUuid) }}</span>
                </button>
                <small>{{ detailNote(item) }}</small>
              </template>
              <template v-else>
                <strong>{{ item.returned ? 'Withdrawal returned' : entryTypeView(item.type).label }}</strong>
                <small>{{ detailNote(item) }}</small>
              </template>
            </span>
          </span>
        </template>
        <template #item.country="{ item }">
          <span v-if="item.group" class="tx-muted">{{ item.group.countries.length > 1 ? `${item.group.countries.length} countries` : item.country || '—' }}</span>
          <CountryPick v-else :code="item.country" />
        </template>
        <template #item.model="{ item }">
          <ModelTag v-if="!item.group" :model="item.model" />
        </template>
        <template #item.orderId="{ item }">
          <router-link v-if="item.orderId && !item.group" class="tx-order" :to="{ path: '/leads', query: { order: item.orderId } }" @click.stop>
            {{ orderDisplayId(item.orderId) }}
          </router-link>
          <span v-else class="tx-muted">—</span>
        </template>
        <template #item.signed="{ item }">
          <span class="tx-amount" :class="{ 'tx-amount--in': item.signed > 0 }">{{ signedDollars(item.signed) }}</span>
        </template>
        <template #item.balanceAfter="{ item }">
          <span class="tx-balance">{{ dollars(item.balanceAfter) }}</span>
        </template>
        <template #no-data>
          <TableFilterEmpty
            noun="transactions"
            unit="transaction"
            :filtered="wallet.transactions.length > 0"
            empty-icon="mdi-swap-vertical"
            :empty-text="isBuyer ? 'Payouts for your leads and withdrawals show up here.' : 'Top-ups, lead charges and withdrawals show up here.'"
            filter-text="No transactions for this period and filters."
            @reset="resetFilters"
          >
            <UiButton v-if="!isBuyer && session.can('wallet.manage')" icon="mdi-plus" @click="router.push(fundsRoute('deposit'))">Add funds</UiButton>
          </TableFilterEmpty>
        </template>
        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="rows.length"
            :items-per-page="itemsPerPage"
            :items-per-page-options="[100, 200, 500]"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <LeadDetailDialog v-model="detailOpen" :lead="detailLead" :loading="detailLoading" :error="detailError" />
  </div>
</template>

<script setup lang="ts">
import { allowExport } from '@/exports'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import LeadDetailDialog from '@/components/LeadDetailDialog.vue'
import ModelTag from '@/components/ModelTag.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import TableCardToolbar from '@/components/ui/TableCardToolbar.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import type { TooltipRow } from '@/charts'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { usePeriodChoice } from '@/composables/usePeriod'
import { countryName } from '@/countries'
import { stamp } from '@/dates'
import { fundsRoute } from '@/funds'
import { modelLabel, paymentModels } from '@/marketOptions'
import { compactDollars, dollars, wholeDollars } from '@/money'
import { reservedOf } from '@/orderBook'
import { leadDisplayId, matchesOrderDisplayId, orderDisplayId } from '@/orderDisplay'
import { SUCCESS_STRONG } from '@/palette'
import { bucketsOf, choicePeriodOf, HOUR, timeOf } from '@/purchases'
import { useLeadStore, type CabinetLead } from '@/stores/leads'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useWalletStore } from '@/stores/wallet'
import { exportTableCsv } from '@/tableCsvExport'
import { useViewport } from '@/viewport'
import { tableCellCopyFromExport } from '@/tableCellCopy'
import { prepareTableHeaders } from '@/tableHeaders'
import {
  entryTypesFor,
  entryTypeView,
  flowBucketsOf,
  walletEntriesOf,
  walletFlowOf,
  type EntryType,
  type WalletEntry,
} from '@/walletEntries'

const BALANCE_COLOR = '#1fb58f'

interface HourGroup {
  from: number
  count: number
  countries: string[]
}

type TxRow = WalletEntry & { group?: HourGroup }

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const wallet = useWalletStore()
const leadStore = useLeadStore()
const market = useMarketStore()

const isBuyer = computed(() => session.payload?.user?.role === 'buyer')
const types = computed(() => entryTypesFor(session.payload?.user?.role))
const chartTypes = computed(() => types.value.filter((type) => type.value !== 'deposit'))
const legend = computed(() => [
  ...chartTypes.value.map((type) => ({ label: type.plural, color: type.color })),
  ...(topUpMarkers.value.length || !isBuyer.value ? [{ label: 'Top-ups', color: SUCCESS_STRONG }] : []),
  { label: 'Balance', color: BALANCE_COLOR, line: true },
])

const choice = usePeriodChoice()
const now = ref(Date.now())
const ready = ref(wallet.transactions.length > 0)
const loading = computed(() => !ready.value)
let clock: ReturnType<typeof setInterval> | undefined

const period = computed(() => choicePeriodOf(choice.value, now.value))
const entries = computed(() => walletEntriesOf(wallet.transactions, leadStore.leads, market.orders))
const flow = computed(() => walletFlowOf(entries.value, period.value.from, period.value.to, types.value))
const inPeriod = computed(() => entries.value.filter((entry) => entry.at >= period.value.from && entry.at < period.value.to))
const flowBuckets = computed(() => flowBucketsOf(entries.value, bucketsOf(period.value)))

const reserved = computed(() => reservedOf(market.orders))
const shownLines = computed(() => flow.value.lines.filter((line) => !(isBuyer.value && line.type.value === 'deposit' && line.count === 0)))
const partialLast = computed(() => (flowBuckets.value.at(-1)?.bucket.to ?? 0) > now.value)
const topUpMarkers = computed(() => flowBuckets.value
  .map((item, index) => ({ index, color: SUCCESS_STRONG, amount: item.totals.deposit }))
  .filter((item) => item.amount > 0))

const chartSubtitle = computed(() => `${period.value.title}, ${period.value.unit === 'hour' ? 'by hour' : 'by day'} · bars are ${isBuyer.value ? 'payouts and withdrawals' : 'charges and withdrawals'}, the line is your balance${topUpMarkers.value.length ? ', green marks are top-ups' : ''}`)

const closingNote = computed(() => {
  if (period.value.to <= now.value) return `At the end of ${new Date(period.value.to - 1).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })}`
  if (isBuyer.value || reserved.value <= 0) return 'Now'
  return `Now · open orders need ${wholeDollars(reserved.value)}`
})

const view = ref<'lead' | 'hour'>('lead')
const viewItems = [
  { title: 'Each lead', value: 'lead' },
  { title: 'By hour', value: 'hour' },
]
const filterHour = ref<number | null>(null)

const filterType = ref<EntryType | ''>(queryType())
const filterSearch = ref('')
const filterModel = ref<string | null>(null)
const filterCountries = ref<string[]>([])

const filterTypeOrNull = computed({
  get: () => filterType.value || null,
  set: (value: string | null) => {
    filterType.value = (value ?? '') as EntryType | ''
  },
})

const typeItems = computed(() => types.value.map((type) => ({ title: type.plural, value: type.value })))

const menuFilterCount = computed(() => (filterType.value ? 1 : 0) + (filterModel.value ? 1 : 0) + filterCountries.value.length)

const chips = computed(() => [
  ...(filterType.value ? [{ key: 'type', label: entryTypeView(filterType.value).plural }] : []),
  ...(filterModel.value ? [{ key: 'model', label: modelLabel(filterModel.value) }] : []),
  ...filterCountries.value.map((code) => ({ key: `country:${code}`, label: countryName(code) })),
  ...(filterHour.value !== null ? [{ key: 'hour', label: `${stamp(filterHour.value)}–${timeOf(filterHour.value + HOUR)}` }] : []),
])

const filtered = computed(() => {
  const search = filterSearch.value.trim().toLowerCase()
  return inPeriod.value.filter((entry) => {
    if (filterType.value && entry.type !== filterType.value) return false
    if (filterModel.value && entry.model !== filterModel.value) return false
    if (filterCountries.value.length && !filterCountries.value.includes(entry.country)) return false
    if (filterHour.value !== null && (entry.at < filterHour.value || entry.at >= filterHour.value + HOUR)) return false
    if (search && !matchesSearch(entry, search)) return false
    return true
  })
})

const rows = computed((): TxRow[] => {
  if (view.value === 'lead') return filtered.value
  const grouped: TxRow[] = []
  const groups = new Map<string, TxRow>()
  for (const entry of filtered.value) {
    if (entry.type !== 'charge' && entry.type !== 'payout') {
      grouped.push(entry)
      continue
    }
    const from = Math.floor(entry.at / HOUR) * HOUR
    const key = `${entry.type}-${from}`
    const group = groups.get(key)
    if (!group?.group) {
      const row: TxRow = { ...entry, id: `group-${key}`, leadUuid: '', orderId: '', lead: null, model: '', group: { from, count: 1, countries: entry.country ? [entry.country] : [] } }
      groups.set(key, row)
      grouped.push(row)
      continue
    }
    group.group.count += 1
    group.amount += entry.amount
    group.signed += entry.signed
    if (entry.country && !group.group.countries.includes(entry.country)) group.group.countries.push(entry.country)
  }
  return grouped
})

const tableTitle = computed(() => (loading.value ? 'Transactions' : `Transactions · ${filtered.value.length.toLocaleString('en-US')}`))

const headers = computed(() => prepareTableHeaders([
  { title: 'Date', key: 'at' },
  { title: 'Details', key: 'details', sortable: false },
  { title: 'Amount', key: 'signed', align: 'end' as const },
  { title: 'Balance after', key: 'balanceAfter', align: 'end' as const },
  { title: 'Country', key: 'country' },
  ...(isBuyer.value ? [] : [{ title: 'Model', key: 'model', align: 'center' as const }]),
  { title: 'Order', key: 'orderId', sortable: false },
], { at: 150, details: 280, signed: 120, balanceAfter: 130, country: 90, model: 76, orderId: 100 }))

const sortBy = ref<{ key: string, order: 'asc' | 'desc' }[]>([{ key: 'at', order: 'desc' }])
const page = ref(1)
const itemsPerPage = ref(100)
const pageCount = computed(() => Math.max(1, Math.ceil(rows.value.length / itemsPerPage.value)))
const { mobile } = useViewport()
const pagedRows = computed(() => [...rows.value].sort((left, right) => right.at - left.at).slice((page.value - 1) * itemsPerPage.value, page.value * itemsPerPage.value))

watch(rows, () => {
  if (page.value > pageCount.value) page.value = pageCount.value
})

const detailOpen = ref(false)
const detailLead = ref<CabinetLead | null>(null)
const detailLoading = ref(false)
const detailError = ref('')

const problem = computed(() => wallet.error || leadStore.error || (isBuyer.value ? '' : market.error))

useLoadErrorToast(problem, () => { void refresh() })

function matchesSearch(entry: WalletEntry, search: string): boolean {
  const lead = entry.lead
  const haystack = [
    lead ? `${lead.firstName} ${lead.lastName}` : '',
    lead?.email ?? '',
    lead?.phone ?? '',
    entry.leadUuid,
    entry.leadUuid ? leadDisplayId(entry.leadUuid) : '',
  ].join(' ').toLowerCase()
  if (haystack.includes(search)) return true
  return entry.orderId !== '' && matchesOrderDisplayId(entry.orderId, search)
}

function leadName(entry: WalletEntry): string {
  const name = `${entry.lead?.firstName ?? ''} ${entry.lead?.lastName ?? ''}`.trim()
  return name || 'Lead'
}

function detailNote(entry: WalletEntry): string {
  if (entry.returned) return 'Request cancelled or rejected, money is back'
  if (entry.type === 'deposit') return 'Credited to your balance'
  if (entry.type === 'withdrawal') return 'Taken out of the wallet'
  if (entry.type === 'payout') return 'Paid for your lead'
  if (entry.stock) return 'Bought from stock'
  if (entry.model === 'cpa') return 'CPA lead sold to you'
  if (entry.model === 'cpl') return 'CPL lead delivered'
  return 'Lead charged'
}

function dayLabel(at: number): string {
  return new Date(at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

function dayOnly(at: number): string {
  return stamp(at).split(',')[0] ?? ''
}

function queryType(): EntryType | '' {
  const value = route.query.type
  return typeof value === 'string' && entryTypesFor(session.payload?.user?.role).some((type) => type.value === value) ? value as EntryType : ''
}

function countLabel(count: number): string {
  if (count === 0) return 'None in this period'
  return `${count.toLocaleString('en-US')} ${count === 1 ? 'transaction' : 'transactions'}`
}

function signedTotal(amount: number, incoming: boolean): string {
  if (amount === 0) return dollars(0)
  return `${incoming ? '+' : '−'}${dollars(Math.abs(amount))}`
}

function toneOf(type: EntryType): 'success' | 'primary' | 'danger' | 'info' {
  if (type === 'deposit') return 'success'
  if (type === 'withdrawal') return 'danger'
  if (type === 'payout') return 'info'
  return 'primary'
}

function groupCountries(codes: string[]): string {
  if (codes.length === 0) return 'No country'
  return codes.slice(0, 4).join(', ') + (codes.length > 4 ? ` +${codes.length - 4}` : '')
}

function onRow(_event: Event, row: { item: TxRow }): void {
  const group = row.item.group
  if (!group) return
  filterHour.value = group.from
  filterType.value = row.item.type
  view.value = 'lead'
}

function phonePick(item: TxRow): void {
  if (item.group) {
    onRow(new Event('click'), { item })
  } else if (item.leadUuid) {
    void openLead(item)
  }
}

function removeChip(key: string): void {
  if (key === 'type') filterType.value = ''
  else if (key === 'model') filterModel.value = null
  else if (key === 'hour') filterHour.value = null
  else if (key.startsWith('country:')) filterCountries.value = filterCountries.value.filter((code) => `country:${code}` !== key)
}

function signedDollars(value: number): string {
  return `${value > 0 ? '+' : '−'}${dollars(Math.abs(value))}`
}

function flowTooltip(index: number): TooltipRow[] {
  const item = flowBuckets.value[index]
  if (!item) return []
  return [
    ...types.value.map((type) => ({
      label: type.plural,
      value: `${type.incoming ? '+' : '−'}${dollars(item.totals[type.value])}`,
      color: type.value === 'deposit' ? SUCCESS_STRONG : type.color,
    })),
    { label: 'Balance', value: dollars(item.balance), color: BALANCE_COLOR },
  ]
}

function exportCell(key: string, entry: WalletEntry): string {
  switch (key) {
    case 'at':
      return `${dayLabel(entry.at)} ${timeOf(entry.at)}`
    case 'details':
      return entry.leadUuid ? `${leadName(entry)} ${leadDisplayId(entry.leadUuid)}` : detailNote(entry)
    case 'type':
      return entryTypeView(entry.type).label
    case 'country':
      return entry.country ? countryName(entry.country) : ''
    case 'model':
      return entry.model ? modelLabel(entry.model) : ''
    case 'orderId':
      return entry.orderId ? orderDisplayId(entry.orderId) : ''
    case 'signed':
      return signedDollars(entry.signed)
    case 'balanceAfter':
      return dollars(entry.balanceAfter)
    default:
      return ''
  }
}

const cellCopy = tableCellCopyFromExport(exportCell)

async function exportCsv(): Promise<void> {
  if (!(await allowExport('transactions', filtered.value.length))) {
    return
  }
  exportTableCsv('transactions.csv', headers.value, filtered.value, exportCell)
}

function resetFilters(): void {
  filterType.value = ''
  filterSearch.value = ''
  filterModel.value = null
  filterCountries.value = []
  filterHour.value = null
}

async function openLead(entry: WalletEntry): Promise<void> {
  detailOpen.value = true
  detailLead.value = entry.lead
  detailError.value = ''
  detailLoading.value = true
  const lead = await leadStore.loadOne(entry.leadUuid)
  detailLoading.value = false
  if (lead) {
    detailLead.value = lead
  } else if (!entry.lead) {
    detailError.value = 'This lead is no longer in your journal'
  }
}

async function refresh(): Promise<void> {
  now.value = Date.now()
  await Promise.all([
    wallet.load().finally(() => { ready.value = true }),
    leadStore.load(),
    isBuyer.value ? Promise.resolve() : market.loadOrders(),
  ])
}

onMounted(() => {
  void refresh()
  clock = setInterval(() => {
    now.value = Date.now()
  }, 60_000)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.transactions__figures {
  margin-bottom: 16px;
}

.transactions__chart {
  margin-bottom: 16px;
}

.transactions__search {
  width: 260px;
}

.tx-phone__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.tx-phone__main strong {
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.tx-phone__main small {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.35;
}

.tx-phone__money small {
  color: var(--lm-muted);
  font-size: 12px;
  white-space: nowrap;
}

.tx-phone__money {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.tx-date {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.tx-details {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.tx-details__icon {
  align-items: center;
  background: color-mix(in srgb, var(--tone) 13%, #fff);
  border-radius: 9px;
  color: var(--tone);
  display: inline-flex;
  flex: 0 0 30px;
  height: 30px;
  justify-content: center;
}

.tx-details__text {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
  min-width: 0;
}

.tx-details__text strong {
  font-weight: 600;
}

.tx-details small,
.tx-muted {
  color: var(--lm-muted);
  font-size: 12px;
}

.tx-details__lead {
  align-items: baseline;
  background: none;
  border: 0;
  color: inherit;
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  gap: 6px;
  padding: 0;
  text-align: left;
}

.tx-details__lead span {
  color: var(--lm-muted);
  font-size: 12px;
}

.tx-details__lead:hover strong {
  color: var(--lm-primary-deep);
  text-decoration: underline;
}

.tx-order {
  color: var(--lm-primary-deep);
  font-weight: 600;
  text-decoration: none;
}

.tx-order:hover {
  text-decoration: underline;
}

.tx-amount {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  white-space: nowrap;
}

.tx-amount--in {
  color: var(--success-strong);
}

.tx-balance {
  color: var(--lm-muted);
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

@media (max-width: 900px) {
  .transactions__search {
    flex: 1;
    width: auto;
  }
}
</style>
