<template>
  <div ref="root" class="admin-ledger">
    <div class="page-head admin-ledger__head">
      <div class="admin-ledger__title">
        <h1>Transactions</h1>
        <p>Every money movement of every account, and what the platform earned.</p>
      </div>
      <div class="admin-ledger__head-actions">
        <PeriodPicker v-model="choice" :now="now" />
        <div class="admin-ledger__buttons">
          <UiButton variant="outline" icon="mdi-download" :disabled="filtered.length === 0" @click="exportCsv">Export CSV</UiButton>
          <UiButton icon="mdi-plus-minus-variant" @click="openAdjust(filter.account || null)">New adjustment</UiButton>
        </div>
      </div>
    </div>
    <AdminPreviewBanner />

    <LedgerAccountStrip v-if="pickedAccount" :account="pickedAccount" @adjust="openAdjust(pickedAccount.id)" @clear="filter.account = ''" />

    <LedgerFigures :totals="totals" :active="filter.type" :scope="scope" :compact="mobile" class="admin-ledger__figures" @pick="filter.type = $event" />

    <LedgerChart
      :buckets="chartBuckets"
      :scope="scope"
      :period-title="period.title"
      :by-hour="period.unit === 'hour'"
      :partial-last="partialLast"
      class="admin-ledger__chart"
    />

    <UiTableCard :title="tableTitle">
      <template #actions>
        <UiSearch v-model="filter.search" placeholder="Account, reference or reason" class="admin-ledger__search" />
        <div class="admin-ledger__tools">
          <UiSegmented v-model="view" :items="viewItems" />
          <UiFilterMenu :count="menuCount" @reset="resetFilters">
            <UiLabeledField label="Type">
              <UiSelect v-model="typeModel" :items="typeItems" placeholder="All types" empty-label="All types" clearable />
            </UiLabeledField>
            <UiLabeledField label="Accounts">
              <UiSegmented v-model="sideModel" :items="sideItems" />
            </UiLabeledField>
            <UiLabeledField label="Account">
              <AccountPicker v-model="accountModel" :role="filter.side" placeholder="Any account" empty-label="Any account" clearable />
            </UiLabeledField>
          </UiFilterMenu>
        </div>
      </template>
      <UiFilterChips :items="chips" @remove="removeChip" @clear="resetFilters" />
      <LedgerTable
        :rows="tableRows"
        :list="listed"
        :narrow="narrow"
        :single-account="pickedAccount !== null"
        :focus-fee="filter.type === 'fee'"
        :fee-type="feeSource"
        :reset-key="resetKey"
        @open="openRow"
        @drill="drill"
      >
        <template #empty>
          <UiEmpty
            v-if="inPeriod.length"
            icon="mdi-filter-variant-remove"
            :title="emptyTitle"
            :text="emptyText"
            compact
            plain
          >
            <UiButton v-if="latestOutside && latestOutside.at >= monthStart && choice.key !== '30'" variant="outline" icon="mdi-calendar-range" @click="showLastMonth">Show last 30 days</UiButton>
            <UiButton v-if="filter.type === 'adjustment'" variant="outline" icon="mdi-plus-minus-variant" @click="openAdjust(filter.account || null)">New adjustment</UiButton>
            <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Reset filters</UiButton>
          </UiEmpty>
          <UiEmpty
            v-else
            icon="mdi-swap-vertical"
            title="No money moved in this period"
            text="Top-ups, lead charges, payouts, withdrawals and adjustments show up here as they happen."
            compact
            plain
          >
            <UiButton v-if="choice.key !== '30'" variant="outline" icon="mdi-calendar-range" @click="showLastMonth">Show last 30 days</UiButton>
          </UiEmpty>
        </template>
      </LedgerTable>
    </UiTableCard>

    <LedgerEntrySheet :row="openedRow" @close="openedId = ''" @adjust="adjustFromSheet" @only="onlyAccount" />
    <LedgerAdjustDialog v-model="adjustOpen" :account-id="adjustAccount" @done="onAdjusted" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { AccountRole, DemoLedgerEntry } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import AccountPicker from '@/components/admin/ledger/AccountPicker.vue'
import LedgerAccountStrip from '@/components/admin/ledger/LedgerAccountStrip.vue'
import LedgerAdjustDialog from '@/components/admin/ledger/LedgerAdjustDialog.vue'
import LedgerChart from '@/components/admin/ledger/LedgerChart.vue'
import LedgerEntrySheet from '@/components/admin/ledger/LedgerEntrySheet.vue'
import LedgerFigures from '@/components/admin/ledger/LedgerFigures.vue'
import LedgerTable from '@/components/admin/ledger/LedgerTable.vue'
import { useMedia } from '@/components/admin/ledger/useMedia'
import {
  EXPORT_COLUMNS,
  LEDGER_TYPES,
  bucketsOfRows,
  centsText,
  countText,
  exportCellOf,
  feeSourceOf,
  groupRows,
  inScope,
  isLedgerFilterType,
  ledgerRowsOf,
  ledgerTypeView,
  ofType,
  scopeRole,
  signedDollars,
  totalsOf,
  walletTitle,
  windowTitle,
  type LedgerFilter,
  type LedgerFilterType,
  type LedgerRow,
  type LedgerView,
} from '@/components/admin/ledger/ledgerModel'
import PeriodPicker from '@/components/PeriodPicker.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { showToast } from '@/composables/useToast'
import { stamp } from '@/dates'
import { replacePageQuery } from '@/pageQuery'
import { bucketsOf, choicePeriodOf } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { exportTableCsv } from '@/tableCsvExport'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const { mobile } = useViewport()
const narrow = useMedia('(max-width: 1279px)')
const root = ref<HTMLElement | null>(null)
const width = ref(window.innerWidth)
const listed = computed(() => mobile.value || width.value < 760)
let observer: ResizeObserver | null = null

const choice = usePeriodChoice()
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const filter = reactive<LedgerFilter>({ type: '', side: '', account: '', wallet: '', search: '', window: null })
const view = ref<LedgerView>('entry')
const viewItems = [
  { title: 'Each entry', value: 'entry' },
  { title: 'By hour', value: 'hour' },
  { title: 'By day', value: 'day' },
]
const sideItems = [
  { title: 'All', value: '' },
  { title: 'Partners', value: 'partner' },
  { title: 'Affiliates', value: 'buyer' },
]
const typeItems = [
  ...LEDGER_TYPES.map((type) => ({ title: type.plural, value: type.value })),
  { title: 'Platform fee on charges', value: 'fee' },
]

const openedId = ref('')
const adjustOpen = ref(false)
const adjustAccount = ref<string | null>(null)

const accountMap = computed(() => new Map(demo.accounts.map((account) => [account.id, account])))
const period = computed(() => choicePeriodOf(choice.value, now.value))
const partialLast = computed(() => period.value.to > now.value)
const pickedAccount = computed(() => demo.account(filter.account))
const pickedWallet = computed(() => (filter.wallet ? demo.accounts.flatMap((account) => account.wallets).find((wallet) => wallet.id === filter.wallet) ?? null : null))
const scope = computed((): AccountRole | '' => scopeRole(filter, accountMap.value))
const feeSource = computed(() => feeSourceOf(scope.value))

const allRows = computed(() => ledgerRowsOf(demo.world.ledger, accountMap.value, demo.world.now))
const inPeriod = computed(() => allRows.value.filter((row) => row.at >= period.value.from && row.at < period.value.to))
const scoped = computed(() => inPeriod.value.filter((row) => inScope(row, filter)))
const filtered = computed(() => scoped.value.filter((row) => ofType(row, filter.type, feeSource.value)))
const tableRows = computed(() => groupRows(filtered.value, view.value))
const totals = computed(() => totalsOf(scoped.value, feeSource.value))

const chartBuckets = computed(() => {
  const chartScope: LedgerFilter = { ...filter, window: null }
  const rows = inPeriod.value.filter((row) => inScope(row, chartScope))
  const accountRows = filter.account ? allRows.value.filter((row) => row.accountId === filter.account) : null
  return bucketsOfRows(rows, bucketsOf(period.value), feeSource.value, accountRows)
})

const openedRow = computed(() => (openedId.value ? allRows.value.find((row) => row.id === openedId.value) ?? null : null))

const tableTitle = computed(() => `Transactions · ${filtered.value.length.toLocaleString('en-US')}`)
const resetKey = computed(() => JSON.stringify([filter, view.value, choice.value]))

const typeModel = computed({
  get: () => filter.type || null,
  set: (value: string | null) => {
    filter.type = isLedgerFilterType(value) ? value : ''
  },
})

const sideModel = computed({
  get: () => filter.side,
  set: (value: string) => {
    filter.side = value === 'partner' || value === 'buyer' ? value : ''
    if (filter.side && pickedAccount.value && pickedAccount.value.role !== filter.side) filter.account = ''
  },
})

const accountModel = computed({
  get: () => filter.account || null,
  set: (value: string | null) => {
    filter.account = value ?? ''
  },
})

const menuCount = computed(() => (filter.type ? 1 : 0) + (filter.side ? 1 : 0) + (filter.account ? 1 : 0) + (filter.wallet ? 1 : 0))

const chips = computed(() => [
  ...(filter.type ? [{ key: 'type', label: filter.type === 'fee' ? 'Platform fee on charges' : ledgerTypeView(filter.type).plural }] : []),
  ...(filter.side ? [{ key: 'side', label: filter.side === 'partner' ? 'Partners only' : 'Affiliates only' }] : []),
  ...(pickedAccount.value ? [{ key: 'account', label: `Account: ${pickedAccount.value.name}` }] : []),
  ...(pickedWallet.value ? [{ key: 'wallet', label: `Wallet: ${walletTitle(pickedWallet.value)}` }] : []),
  ...(filter.window ? [{ key: 'window', label: windowTitle(filter.window) }] : []),
])

const monthStart = computed(() => choicePeriodOf({ key: '30', from: '', to: '' }, now.value).from)

const latestOutside = computed(() => {
  const search: LedgerFilter = { ...filter, window: null }
  return allRows.value.find((row) => row.at < period.value.from && inScope(row, search) && ofType(row, filter.type, feeSource.value)) ?? null
})

const emptyTitle = computed(() => {
  if (!filter.type || filter.window || filter.search.trim()) return 'Nothing matches'
  const what = filter.type === 'fee' ? 'Platform fee' : ledgerTypeView(filter.type).plural
  return `No ${what.toLowerCase()} in this period`
})

const emptyText = computed(() => {
  const who = pickedAccount.value ? ` for ${pickedAccount.value.name}` : ''
  if (latestOutside.value && !filter.window && !filter.search.trim()) return `The latest one${who} was on ${stamp(latestOutside.value.at)}.`
  if (pickedAccount.value) return `${pickedAccount.value.name} has nothing like this in the period.`
  return 'No transactions for this period and filters.'
})

function readQuery(): void {
  const query = route.query
  const type = isLedgerFilterType(query.type) ? query.type : ''
  const account = typeof query.account === 'string' && demo.account(query.account) ? query.account : ''
  const side = query.side === 'partner' || query.side === 'buyer' ? query.side : ''
  const search = typeof query.q === 'string' ? query.q : ''
  const wallet = typeof query.wallet === 'string' && demo.accounts.some((item) => item.wallets.some((entry) => entry.id === query.wallet)) ? query.wallet : ''
  if (wallet !== filter.wallet) filter.wallet = wallet
  if (query.new === 'adjustment' && !adjustOpen.value) openAdjust(account || null)
  if (type !== filter.type || account !== filter.account) filter.window = null
  if (type !== filter.type) filter.type = type
  if (account !== filter.account) filter.account = account
  if (side !== filter.side) filter.side = side
  if (search !== filter.search.trim()) filter.search = search
}

function writeQuery(): void {
  const next: Record<string, string> = {}
  if (filter.account) next.account = filter.account
  if (filter.wallet) next.wallet = filter.wallet
  if (adjustOpen.value) next.new = 'adjustment'
  if (filter.type) next.type = filter.type
  if (filter.side) next.side = filter.side
  if (filter.search.trim()) next.q = filter.search.trim()
  replacePageQuery(router, route, next)
}

function removeChip(key: string): void {
  if (key === 'type') filter.type = ''
  else if (key === 'side') filter.side = ''
  else if (key === 'account') filter.account = ''
  else if (key === 'wallet') filter.wallet = ''
  else if (key === 'window') filter.window = null
}

function resetFilters(): void {
  filter.type = ''
  filter.side = ''
  filter.account = ''
  filter.wallet = ''
  filter.search = ''
  filter.window = null
}

function drill(row: LedgerRow): void {
  if (!row.group) return
  filter.window = { from: row.group.from, to: row.group.to }
  filter.type = row.type
  if (row.group.accountId) filter.account = row.group.accountId
  view.value = 'entry'
}

function showLastMonth(): void {
  choice.value = { key: '30', from: '', to: '' }
}

function openRow(row: LedgerRow): void {
  openedId.value = row.id
}

function onlyAccount(accountId: string): void {
  openedId.value = ''
  resetFilters()
  filter.account = accountId
}

function openAdjust(accountId: string | null): void {
  adjustAccount.value = accountId
  adjustOpen.value = true
}

function adjustFromSheet(accountId: string): void {
  openedId.value = ''
  openAdjust(accountId)
}

function onAdjusted(entry: DemoLedgerEntry): void {
  now.value = Date.now()
  const account = demo.account(entry.accountId)
  const shown = filtered.value.some((row) => row.id === entry.id)
  showToast({
    title: shown ? 'Balance adjusted' : 'Balance adjusted, your filters hide it',
    lines: [`${account?.name ?? 'Account'}: ${signedDollars(entry.amountCents)}, balance ${centsText(entry.balanceAfterCents)}`],
    action: { label: 'Details', run: () => showEntry(entry) },
  })
}

function showEntry(entry: DemoLedgerEntry): void {
  if (route.path === '/ledger') {
    openedId.value = entry.id
    return
  }
  void router.push({ path: '/ledger', query: { account: entry.accountId, type: 'adjustment' } })
}

function exportCsv(): void {
  const rows = [...filtered.value].sort((left, right) => right.at - left.at)
  if (rows.length === 0) return
  exportTableCsv('transactions.csv', EXPORT_COLUMNS, rows, exportCellOf)
  demo.log('security', `Exported ${countText(rows.length, 'transaction', 'transactions')} to CSV`, null)
  showToast(`${countText(rows.length, 'transaction', 'transactions')} exported`)
}

readQuery()

watch(() => route.query, () => {
  if (route.path === '/ledger') readQuery()
})

watch(() => [filter.type, filter.account, filter.wallet, filter.side, filter.search, adjustOpen.value], writeQuery)

onMounted(() => {
  observer = new ResizeObserver(([entry]) => {
    if (entry) width.value = entry.contentRect.width
  })
  if (root.value) observer.observe(root.value)
  clock = setInterval(() => {
    now.value = Date.now()
  }, 30_000)
})

onUnmounted(() => {
  observer?.disconnect()
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.admin-ledger__head {
  flex-wrap: wrap;
}

.admin-ledger__title {
  flex: 1 1 360px;
}

.admin-ledger__head-actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.admin-ledger__buttons {
  display: flex;
  gap: 8px;
}

.admin-ledger__figures,
.admin-ledger__chart {
  margin-bottom: 16px;
}

.admin-ledger__search {
  width: 280px;
}

.admin-ledger__tools {
  display: flex;
  gap: 8px;
}

@media (max-width: 900px) {
  .admin-ledger__search {
    flex: 1 1 220px;
    width: auto;
  }
}

@media (max-width: 767px) {
  .admin-ledger__head-actions {
    justify-content: stretch;
    width: 100%;
  }

  .admin-ledger__head-actions > :deep(*) {
    flex: 1 1 auto;
  }

  .admin-ledger__buttons > :deep(*) {
    flex: 1 1 0;
  }
}

@media (max-width: 600px) {
  .admin-ledger__tools {
    justify-content: space-between;
    width: 100%;
  }
}
</style>
