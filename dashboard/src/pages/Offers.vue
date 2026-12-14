<template>
  <div class="offers-page" :class="tableListLayoutClass">
    <div class="page-head">
      <div>
        <h1>Offers</h1>
        <p>{{ isAdmin ? 'Approve an affiliate before leads are accepted. Affiliate CR is for this vertical × geo × traffic.' : 'Offer volume against a cap. Leads start after a manager approves it.' }}</p>
      </div>
      <UiButton v-if="isBuyer" variant="outline" icon="mdi-plus" @click="show">Create</UiButton>
    </div>

    <OfferFormDialog v-model="open" />

    <FormDialog
      v-model="rejectOpen"
      title="Reject this offer"
      hint="The affiliate sees this note next to the rejected offer."
      submit-label="Reject offer"
      :error="rejectError"
      :loading="acting !== ''"
      :max-width="480"
      @submit="reject"
    >
      <UiField label="Note for the affiliate">
        <UiTextarea v-model="rejectNote" :rows="3" placeholder="For example: the declared CR is too far from your real results" />
      </UiField>
    </FormDialog>

    <v-alert v-if="actionError || market.error" type="error" variant="tonal" class="mb-4">
      {{ actionError || market.error }}
    </v-alert>

    <CollapsibleFilterPanel
      class="offers-filter-panel"
      aria-label="Offer filters"
      :active-count="activeFilterCount"
    >
      <template #mobile-actions>
        <UiButton variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
      </template>
      <div class="offers-filters__row" :data-admin="isAdmin ? '1' : '0'">
        <UiLabeledField label="Status">
          <UiSelect
            v-model="filterStatuses"
            :items="statusItems"
            placeholder="All statuses"
            empty-label="All statuses"
            multiple
            clearable
          />
        </UiLabeledField>
        <UiLabeledField label="Vertical">
          <UiSelect
            v-model="filterVerticals"
            :items="verticals"
            placeholder="All verticals"
            empty-label="All verticals"
            multiple
            clearable
          >
            <template #value="{ items }">
              <span v-if="items.length === 0" class="stock-select__placeholder">All verticals</span>
              <span v-else class="stock-select-picks">
                <span v-for="item in items" :key="String(item.value)" class="stock-select-pick">
                  <v-icon :icon="verticalIcon(String(item.value))" :color="verticalColor(String(item.value))" size="14" />
                  {{ item.title }}
                </span>
              </span>
            </template>
            <template #option="{ item }">
              <v-icon :icon="verticalIcon(String(item.value))" :color="verticalColor(String(item.value))" size="16" />
              <span>{{ item.title }}</span>
            </template>
          </UiSelect>
        </UiLabeledField>
        <UiLabeledField label="Country">
          <CountryMultiSelect v-model="filterCountries" />
        </UiLabeledField>
        <UiLabeledField v-if="isAdmin" label="Affiliate">
          <UiSelect
            v-model="filterBuyer"
            :items="buyerItems"
            placeholder="All affiliates"
            empty-label="All affiliates"
            searchable
            search-placeholder="Search affiliate"
            clearable
          />
        </UiLabeledField>
      </div>
      <div class="offers-filters__bar">
        <PeriodPicker
          :model-value="periodModel"
          :now="now"
          :all="period === null"
          allow-all
          future
          align="left"
          bar
          v-model:zone="zone"
          @update:model-value="period = $event"
          @clear="period = null"
        />
        <div class="offers-filters__toolbar-end">
          <UiButton class="filter-panel-reset" variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
        </div>
      </div>
    </CollapsibleFilterPanel>

    <UiTableCard title="Offers">
      <template #actions>
        <TableCardToolbar
          :refresh-loading="market.loading"
          :export-disabled="filtered.length === 0"
          @refresh="refresh()"
          @export="exportCsv"
        />
      </template>
      <UiDataTable
        v-model:page="page"
        v-model:items-per-page="itemsPerPage"
        :headers="headers"
        :items="filtered"
        :loading="market.loading"
        :items-per-page-options="[100, 200, 500]"
        item-value="id"
        hover
        fixed-header
      >
        <template #item.vertical="{ item }">
          <span class="offer-entity">
            <v-icon :icon="verticalIcon(item.vertical)" :color="verticalColor(item.vertical)" size="18" />
            {{ verticalLabel(item.vertical) }}
          </span>
        </template>
        <template #item.trafficSource="{ item }">
          <span class="offer-entity">
            <v-icon :icon="trafficIcon(item.trafficSource)" :color="trafficColor(item.trafficSource)" size="18" />
            {{ trafficLabel(item.trafficSource) }}
          </span>
        </template>
        <template #item.geo="{ item }">
          <CountryPick :code="item.geo" />
        </template>
        <template #item.when="{ item }">
          {{ item.stock ? 'Stock' : item.serviceOn }}
        </template>
        <template #item.status="{ item }">
          <StatusChip :status="item.status" />
        </template>
        <template #item.supplied="{ item }">
          {{ item.supplied }} / {{ item.volume }}
        </template>
        <template #item.presetCr="{ item }">
          <span class="offer-cr">{{ item.presetCr }}%</span>
        </template>
        <template #item.buyerCr="{ item }">
          <v-tooltip v-if="item.buyerDecided > 0" location="top">
            <template #activator="{ props: tip }">
              <span
                v-bind="tip"
                class="offer-cr"
                :class="buyerCrClass(item)"
              >{{ item.buyerCr ?? '—' }}%</span>
            </template>
            <span>
              {{ item.buyerApproved }} approved · {{ item.buyerRejected }} rejected · {{ item.buyerWaiting }} waiting
              ({{ item.buyerSold }} sold)
            </span>
          </v-tooltip>
          <span v-else class="offer-cr offer-cr--empty">—</span>
        </template>
        <template #item.moderate="{ item }">
          <div v-if="isAdmin && item.status === 'pending'" class="order-actions">
            <UiButton :loading="acting === item.id" @click="moderate(item.id, 'approve')">Approve</UiButton>
            <UiButton variant="outline" :loading="acting === item.id" @click="askReject(item)">Reject</UiButton>
          </div>
        </template>
        <template #no-data>
          <TableFilterEmpty
            noun="offers"
            unit="offer"
            :filtered="activeFilterCount > 0"
            empty-icon="mdi-tag-outline"
            @reset="resetFilters"
          />
        </template>
        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="filtered.length"
            :items-per-page="itemsPerPage"
            :items-per-page-options="[100, 200, 500]"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import FormDialog from '@/components/FormDialog.vue'
import OfferFormDialog from '@/components/OfferFormDialog.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatusChip from '@/components/StatusChip.vue'
import CollapsibleFilterPanel from '@/components/ui/CollapsibleFilterPanel.vue'
import TableCardToolbar from '@/components/ui/TableCardToolbar.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiField from '@/components/ui/UiField.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { useTableListLayout } from '@/composables/useTableListLayout'
import { countryName } from '@/countries'
import { countFilledFilters } from '@/filterCount'
import {
  trafficColor,
  trafficIcon,
  trafficLabel,
  verticalColor,
  verticalIcon,
  verticalLabel,
  verticals,
} from '@/marketOptions'
import { type PeriodChoice } from '@/purchases'
import { exportTableCsv, cellToString } from '@/tableCsvExport'
import { prepareTableHeaders } from '@/tableHeaders'
import { useMarketStore, type OfferRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { browserZone, zonedRange } from '@/zonedPeriod'

const session = useSessionStore()
const router = useRouter()
const market = useMarketStore()
const { tableListLayoutClass } = useTableListLayout()
const isAdmin = computed(() => session.payload?.user?.role === 'admin')
const isBuyer = computed(() => session.payload?.user?.role === 'buyer')

watch(isBuyer, (buyer) => {
  if (buyer) void router.replace('/demands')
}, { immediate: true })

const open = ref(false)
const acting = ref('')
const actionError = ref('')

const filterStatuses = ref<string[]>([])
const filterVerticals = ref<string[]>([])
const filterCountries = ref<string[]>([])
const filterBuyer = ref<string | null>(null)
const period = ref<PeriodChoice | null>({ key: 'today', from: '', to: '' })
const periodModel = computed<PeriodChoice>(() => period.value ?? { key: 'today', from: '', to: '' })
const zone = ref(browserZone)
const now = ref(Date.now())
const page = ref(1)
const itemsPerPage = ref(100)

const statusItems = [
  { title: 'Pending', value: 'pending' },
  { title: 'Approved', value: 'approved' },
  { title: 'Rejected', value: 'rejected' },
  { title: 'Finished', value: 'finished' },
]

const buyerItems = computed(() => {
  const byId = new Map<string, string>()
  for (const offer of market.offers) {
    if (offer.buyerId && !byId.has(offer.buyerId)) {
      byId.set(offer.buyerId, offer.buyerEmail || offer.buyerId)
    }
  }
  return [...byId.entries()]
    .map(([value, title]) => ({ title, value }))
    .sort((left, right) => left.title.localeCompare(right.title))
})

const activeFilterCount = computed(() => countFilledFilters({
  statuses: filterStatuses.value,
  verticals: filterVerticals.value,
  countries: filterCountries.value,
  buyer: filterBuyer.value,
  period: period.value?.key === 'today' ? '' : 'on',
}))

function inPeriod(day: string): boolean {
  if (period.value === null) {
    return true
  }
  if (day === '') {
    return false
  }
  const range = zonedRange(period.value, Date.now(), zone.value)
  return day >= range.first && day <= range.last
}

const filtered = computed(() => market.offers.filter((row) => {
  if (filterStatuses.value.length > 0 && !filterStatuses.value.includes(row.status)) {
    return false
  }
  if (filterVerticals.value.length > 0 && !filterVerticals.value.includes(row.vertical)) {
    return false
  }
  if (filterCountries.value.length > 0 && !filterCountries.value.includes(row.geo)) {
    return false
  }
  if (filterBuyer.value && row.buyerId !== filterBuyer.value) {
    return false
  }
  if (!inPeriod(row.stock ? '' : (row.serviceOn ?? ''))) {
    return false
  }
  return true
}))

const pageCount = computed(() => Math.max(1, Math.ceil(filtered.value.length / itemsPerPage.value)))

watch(filtered, () => {
  if (page.value > pageCount.value) {
    page.value = pageCount.value
  }
})

watch(
  [filterStatuses, filterVerticals, filterCountries, filterBuyer, period, zone],
  () => {
    page.value = 1
  },
)

const headers = computed(() => {
  const rows: { title: string; key: string; sortable?: boolean; align?: 'start' | 'center' | 'end' }[] = [
    { title: 'Vertical', key: 'vertical' },
    { title: 'Traffic', key: 'trafficSource' },
    { title: 'Geo', key: 'geo' },
    { title: 'Date', key: 'when' },
    { title: 'Status', key: 'status' },
    { title: 'Supplied', key: 'supplied', align: 'end' },
    { title: 'Preset CR', key: 'presetCr', align: 'end' },
  ]
  if (isAdmin.value) {
    rows.push(
      { title: 'Affiliate CR', key: 'buyerCr', align: 'end' },
      { title: 'Affiliate', key: 'buyerEmail' },
    )
  }
  // Same sizing as Leads (minWidths only, auto layout). Not key `actions`:
  // sticky pin leaves a hole on this sparse table.
  rows.push(
    { title: '', key: 'moderate', sortable: false, align: 'end' },
  )
  return prepareTableHeaders(rows, {
    vertical: 100,
    trafficSource: 124,
    geo: 112,
    when: 112,
    status: 100,
    supplied: 100,
    presetCr: 100,
    buyerCr: 100,
    buyerEmail: 160,
    moderate: 168,
  })
})

function buyerCrClass(item: OfferRow): string {
  if (item.buyerCr == null) {
    return 'offer-cr--empty'
  }
  const delta = item.buyerCr - item.presetCr
  if (delta >= 0) {
    return 'offer-cr--ok'
  }
  if (delta >= -5) {
    return 'offer-cr--warn'
  }
  return 'offer-cr--bad'
}

function resetFilters(): void {
  filterStatuses.value = []
  filterVerticals.value = []
  filterCountries.value = []
  filterBuyer.value = null
  period.value = { key: 'today', from: '', to: '' }
  zone.value = browserZone
  page.value = 1
}

function exportCsv(): void {
  exportTableCsv('offers.csv', headers.value, filtered.value, offerExportCell)
}

function offerExportCell(key: string, item: OfferRow): string {
  switch (key) {
    case 'status':
      return item.status
    case 'vertical':
      return verticalLabel(item.vertical)
    case 'trafficSource':
      return trafficLabel(item.trafficSource)
    case 'geo':
      return countryName(item.geo)
    case 'when':
      return item.stock ? 'Stock' : (item.serviceOn ?? '')
    case 'supplied':
      return `${item.supplied} / ${item.volume}`
    case 'presetCr':
      return `${item.presetCr}%`
    case 'buyerCr':
      return item.buyerCr == null ? '—' : `${item.buyerCr}%`
    default:
      return cellToString((item as unknown as Record<string, unknown>)[key])
  }
}

async function refresh(): Promise<void> {
  await market.loadPresets()
  await market.loadOffers()
}

function show(): void {
  open.value = true
}

const rejectOpen = ref(false)
const rejecting = ref<OfferRow | null>(null)
const rejectNote = ref('')
const rejectError = ref('')

function askReject(item: OfferRow): void {
  rejecting.value = item
  rejectNote.value = ''
  rejectError.value = ''
  rejectOpen.value = true
}

async function reject(): Promise<void> {
  const item = rejecting.value
  if (!item) return
  if (rejectNote.value.trim().length < 5) {
    rejectError.value = 'Write at least 5 characters so the affiliate knows why'
    return
  }
  acting.value = item.id
  rejectError.value = ''
  try {
    await market.moderateOffer(item.id, 'reject', rejectNote.value.trim())
    rejectOpen.value = false
  } catch (error) {
    rejectError.value = error instanceof Error ? error.message : 'The offer was not rejected'
  } finally {
    acting.value = ''
  }
}

async function moderate(id: string, action: 'approve' | 'reject'): Promise<void> {
  acting.value = id
  actionError.value = ''
  try {
    await market.moderateOffer(id, action)
  } catch (error) {
    actionError.value = error instanceof Error ? error.message : 'Moderation failed'
  } finally {
    acting.value = ''
  }
}

onMounted(() => {
  if (isBuyer.value) return
  void refresh()
})
</script>

<style scoped>
.offers-filter-panel {
  margin-bottom: 16px;
}

.offers-filters__row {
  align-items: end;
  display: grid;
  gap: 14px 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.offers-filters__row[data-admin='1'] {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.offers-filters__bar {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  margin-top: 12px;
  min-width: 0;
}

.offers-filters__toolbar-end {
  align-items: center;
  display: flex;
  flex: 0 0 auto;
  gap: 8px;
  height: var(--lm-control-height);
  padding-bottom: 1px;
}

.offers-filters__toolbar-end :deep(.ui-btn--ghost) {
  font-size: 14px;
  height: auto !important;
  min-height: var(--lm-control-height) !important;
  padding: 0 12px !important;
}

.order-actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  white-space: nowrap;
}

.offer-entity {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.offer-cr {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.offer-cr--empty {
  color: var(--lm-muted);
  font-weight: 500;
}

.offer-cr--ok {
  color: #0f7a45;
}

.offer-cr--warn {
  color: #a15c00;
}

.offer-cr--bad {
  color: #b42318;
}

@media (max-width: 1100px) {
  .offers-filters__row,
  .offers-filters__row[data-admin='1'] {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .offers-filters__row {
    grid-template-columns: 1fr;
  }
}
</style>
