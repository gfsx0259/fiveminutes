<template>
  <div class="leads-page" :class="tableListLayoutClass">
    <div class="page-head">
      <div>
        <h1>{{ pageTitle }}</h1>
        <p>{{ leadLine }}</p>
      </div>
    </div>

    <div v-if="isAdmin" class="leads-scope">
      <UiSegmented
        v-model="leadScope"
        variant="tabs"
        aria-label="Lead lists"
        :items="scopeItems"
      />
    </div>

    <CollapsibleFilterPanel
      class="leads-filter-panel"
      aria-label="Lead filters"
      :active-count="activeFilterCount"
    >
      <template #mobile-actions>
        <UiButton variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
      </template>
      <div class="leads-filters__toolbar">
        <div v-if="isPartner" class="leads-filters__main leads-filters__main--partner">
          <UiLabeledField label="Lead ID">
            <UiInput
              v-model="filterLeadId"
              class="lead-order-filter-input"
              placeholder="LD-… or uuid"
            />
          </UiLabeledField>
          <UiLabeledField label="Country">
            <CountryMultiSelect v-model="filterCountries" />
          </UiLabeledField>
          <UiLabeledField label="Name">
            <UiInput v-model="filterName" placeholder="Contains…" />
          </UiLabeledField>
          <UiLabeledField label="Email">
            <UiInput v-model="filterEmail" placeholder="Contains…" />
          </UiLabeledField>
          <UiLabeledField label="Partner status">
            <UiInput v-model="filterClientStatus" placeholder="Contains…" />
          </UiLabeledField>
        </div>
        <div v-else class="leads-filters__main">
          <UiLabeledField label="Lead ID">
            <UiInput
              v-model="filterLeadId"
              class="lead-order-filter-input"
              placeholder="LD-… or uuid"
            />
          </UiLabeledField>
          <UiLabeledField label="Vertical">
            <UiSelect
              v-model="filterVerticals"
              :items="verticalItems"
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
          <UiLabeledField label="Traffic source">
            <UiSelect
              v-model="filterTraffics"
              :items="trafficSources"
              placeholder="All sources"
              empty-label="All sources"
              multiple
              clearable
            >
              <template #value="{ items }">
                <span v-if="items.length === 0" class="stock-select__placeholder">All sources</span>
                <span v-else class="stock-select-picks">
                  <span v-for="item in items" :key="String(item.value)" class="stock-select-pick">
                    <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="14" />
                    {{ item.title }}
                  </span>
                </span>
              </template>
              <template #option="{ item }">
                <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="16" />
                <span>{{ item.title }}</span>
              </template>
            </UiSelect>
          </UiLabeledField>
        </div>
      </div>
      <div
        v-show="filterPanelCompact || advancedOpen"
        class="leads-filters__advanced"
        :class="{ 'leads-filters__advanced--partner': isPartner, 'leads-filters__advanced--admin': isAdmin }"
      >
        <template v-if="isPartner">
          <UiLabeledField label="Status">
            <UiSelect
              v-model="filterStatuses"
              :items="statusFilterItems"
              placeholder="All statuses"
              empty-label="All statuses"
              multiple
              clearable
            />
          </UiLabeledField>
          <UiLabeledField label="Deposit">
            <UiSelect
              v-model="filterDeposit"
              :items="depositFilterItems"
              placeholder="Any"
              empty-label="Any"
              clearable
            />
          </UiLabeledField>
          <UiLabeledField label="Vertical">
            <UiSelect
              v-model="filterVerticals"
              :items="verticalItems"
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
          <UiLabeledField label="Traffic source">
            <UiSelect
              v-model="filterTraffics"
              :items="trafficSources"
              placeholder="All sources"
              empty-label="All sources"
              multiple
              clearable
            >
              <template #value="{ items }">
                <span v-if="items.length === 0" class="stock-select__placeholder">All sources</span>
                <span v-else class="stock-select-picks">
                  <span v-for="item in items" :key="String(item.value)" class="stock-select-pick">
                    <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="14" />
                    {{ item.title }}
                  </span>
                </span>
              </template>
              <template #option="{ item }">
                <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="16" />
                <span>{{ item.title }}</span>
              </template>
            </UiSelect>
          </UiLabeledField>
        </template>
        <template v-else>
          <UiLabeledField v-if="isAdmin" label="Partner">
            <UiSelect v-model="filterPartner" :items="partnerFilterItems" placeholder="Any partner" empty-label="Any partner" searchable search-placeholder="Search partner" clearable />
          </UiLabeledField>
          <UiLabeledField v-if="isAdmin" label="Affiliate">
            <UiSelect v-model="filterAffiliate" :items="affiliateFilterItems" placeholder="Any affiliate" empty-label="Any affiliate" searchable search-placeholder="Search affiliate" clearable />
          </UiLabeledField>
          <UiLabeledField label="Phone">
            <UiInput v-model="filterPhone" placeholder="Contains…" />
          </UiLabeledField>
          <UiLabeledField label="Email">
            <UiInput v-model="filterEmail" placeholder="Contains…" />
          </UiLabeledField>
          <UiLabeledField label="Status">
            <UiSelect
              v-model="filterStatuses"
              :items="statusFilterItems"
              placeholder="All statuses"
              empty-label="All statuses"
              multiple
              clearable
            />
          </UiLabeledField>
        </template>
      </div>
      <div class="leads-filters__bar">
        <PeriodPicker
          :model-value="periodModel"
          :now="now"
          :all="period === null"
          allow-all
          align="left"
          bar
          v-model:zone="zone"
          @update:model-value="period = $event"
          @clear="period = null"
        />
        <div v-if="!filterPanelCompact" class="leads-filters__toolbar-end">
          <UiButton
            variant="outline"
            :icon="advancedOpen ? 'mdi-chevron-up' : 'mdi-tune-variant'"
            @click="advancedOpen = !advancedOpen"
          >
            More filters
            <span v-if="advancedFiltersCount > 0" class="leads-filters__badge">{{ advancedFiltersCount }}</span>
          </UiButton>
          <UiButton class="filter-panel-reset" variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
        </div>
      </div>
    </CollapsibleFilterPanel>


    <LeadDetailDialog
      v-model="detailOpen"
      :lead="detailLead"
      :loading="detailLoading"
      :error="detailError"
      :open-reject="detailRejectFlow"
      @update:model-value="onDetailOpenChange"
      @converted="onLeadConverted"
    />

    <UiTableCard :title="pageTitle">
      <template #actions>
        <TableCardToolbar
          :refresh-loading="listLoading"
          :export-disabled="total === 0 || !session.can('reports.export')"
          @refresh="reloadList()"
          @export="exportCsv"
        />
      </template>
      <UiDataTable
        v-model:sort-by="sortBy"
        :page="1"
        :items-per-page="itemsPerPage"
        :headers="headers"
        :items="filtered"
        :custom-key-sort="serverOrder"
        :loading="listLoading"
        :items-per-page-options="[100, 200, 500]"
        item-value="uuid"
        hover
        fixed-header
        class="lead-table"
        :cell-copy-value="leadTableCellCopy"
      >
        <template #item.leadId="{ item }">
          <span class="lead-id">{{ leadDisplayId(item.uuid) }}</span>
        </template>
        <template #item.vertical="{ item }">
          <span v-if="item.vertical" class="lead-entity">
            <v-icon :icon="verticalIcon(item.vertical)" :color="verticalColor(item.vertical)" size="18" />
            {{ verticalLabel(item.vertical) }}
          </span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.country="{ item }">
          <CountryPick :code="item.country" label="name" />
        </template>
        <template #item.trafficSource="{ item }">
          <span v-if="item.trafficSource" class="lead-entity">
            <v-icon :icon="trafficIcon(item.trafficSource)" :color="trafficColor(item.trafficSource)" size="18" />
            {{ trafficLabel(item.trafficSource) }}
          </span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.firstName="{ item }">
          {{ item.firstName || '—' }}
        </template>
        <template #item.lastName="{ item }">
          {{ item.lastName || '—' }}
        </template>
        <template #item.phone="{ item }">
          <span v-if="item.contactsHidden" class="lead-hidden"><v-icon icon="mdi-lock-outline" size="14" />{{ HIDDEN_CONTACT }}</span>
          <span v-else>{{ item.phone || '—' }}</span>
        </template>
        <template #item.email="{ item }">
          <span v-if="item.contactsHidden" class="lead-hidden"><v-icon icon="mdi-lock-outline" size="14" />{{ HIDDEN_CONTACT }}</span>
          <span v-else class="lead-email" :title="item.email || undefined">{{ item.email || '—' }}</span>
        </template>
        <template #item.ip="{ item }">
          <span class="lead-ip">{{ item.ip || '—' }}</span>
        </template>
        <template #item.liveInject="{ item }">
          <div v-if="item.liveInjectStatus" class="lead-inject">
            <StatusChip
              :status="item.liveInjectStatus"
              :title="liveInjectHint(item)"
            />
            <span
              v-if="item.liveInjectStatus === 'scheduled' && item.liveInjectDueAt"
              class="lead-inject__due text-medium-emphasis"
            >
              {{ stamp(item.liveInjectDueAt) }}
            </span>
          </div>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.status="{ item }">
          <StatusChip v-if="item.isTest" status="test" label="Test" />
          <StatusChip v-else :status="item.status" :label="statusLabel(item.status ?? '')" :title="item.status === 'expired' ? EXPIRED_HINT : undefined" />
        </template>
        <template #item.partnerDelivery="{ item }">
          <StatusChip
            v-if="item.deliveryError"
            status="failed"
            tone="error"
            label="Error"
          />
          <StatusChip
            v-else-if="item.isDelivered"
            status="delivered"
            tone="success"
            label="Delivered"
          />
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.clientStatus="{ item }">
          <span v-if="item.clientStatus" class="lead-client-status">{{ item.clientStatus }}</span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.clientDeposit="{ item }">
          <StatusChip
            v-if="item.clientRejected"
            status="rejected"
            tone="error"
            label="Rejected"
          />
          <StatusChip
            v-else-if="item.clientDeposit || item.clientStatus"
            :status="item.clientDeposit ? 'success' : 'default'"
            :tone="item.clientDeposit ? 'success' : 'default'"
            :label="item.clientDeposit ? 'Yes' : 'No'"
          />
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.actions="{ item }">
          <div class="lead-actions ui-table-cell-actions" @click.stop>
            <UiButton
              v-if="canCreatePreset(item)"
              class="lead-actions__create ui-table-cell-actions__btn"
              variant="primary"
              icon="mdi-playlist-plus"
              @click="openCreatePreset(item)"
            >
              Create preset
            </UiButton>
            <v-btn
              v-else
              class="lead-actions__icon ui-table-cell-actions__btn"
              icon="mdi-eye"
              variant="text"
              size="small"
              :aria-label="`View lead ${leadDisplayId(item.uuid)}`"
              title="View lead"
              @click="openLead(item)"
            />
            <span class="lead-actions__menu">
              <v-menu location="bottom end" content-class="lead-row-menu">
                <template #activator="{ props: menuProps }">
                  <button
                    type="button"
                    class="lead-actions__more"
                    :disabled="acting === item.uuid"
                    :aria-label="`More actions for lead ${leadDisplayId(item.uuid)}`"
                    title="More"
                    v-bind="menuProps"
                  >
                    <v-icon icon="mdi-dots-horizontal" size="20" />
                  </button>
                </template>
              <div class="lead-row-menu__list">
                <button
                  v-if="canCreatePreset(item)"
                  type="button"
                  class="lead-row-menu__item ui-table-cell-actions__menu-only"
                  @click="openCreatePreset(item)"
                >
                  <v-icon icon="mdi-playlist-plus" size="18" class="lead-row-menu__icon" />
                  Create preset
                </button>
                <button
                  type="button"
                  class="lead-row-menu__item"
                  :class="{ 'ui-table-cell-actions__menu-only': !canCreatePreset(item) }"
                  @click="openLead(item)"
                >
                  <v-icon icon="mdi-eye-outline" size="18" class="lead-row-menu__icon" />
                  View lead
                </button>
                <button type="button" class="lead-row-menu__item" @click="copyLeadUuid(item.uuid)">
                  <v-icon icon="mdi-identifier" size="18" class="lead-row-menu__icon" />
                  Copy lead UUID
                </button>
                <button v-if="!item.contactsHidden" type="button" class="lead-row-menu__item" @click="copyWithLabel(item.phone, 'Phone')">
                  <v-icon icon="mdi-phone" size="18" class="lead-row-menu__icon" />
                  Copy phone
                </button>
                <button v-if="!item.contactsHidden" type="button" class="lead-row-menu__item" @click="copyWithLabel(item.email, 'Email')">
                  <v-icon icon="mdi-email-outline" size="18" class="lead-row-menu__icon" />
                  Copy email
                </button>
                <button
                  v-if="leadCanConvert(item)"
                  type="button"
                  class="lead-row-menu__item"
                  :disabled="acting === item.uuid"
                  @click="approveLeadRow(item)"
                >
                  <v-icon icon="mdi-check-circle-outline" size="18" class="lead-row-menu__icon" />
                  Approve (deposit)
                </button>
                <button
                  v-if="canRequest(item)"
                  type="button"
                  class="lead-row-menu__item"
                  :disabled="acting === item.uuid"
                  @click="requestLeadAgain(item)"
                >
                  <v-icon icon="mdi-reload" size="18" class="lead-row-menu__icon" />
                  Request again
                </button>
                <button
                  v-if="leadCanConvert(item)"
                  type="button"
                  class="lead-row-menu__item"
                  @click="openLeadReject(item)"
                >
                  <v-icon icon="mdi-close-circle-outline" size="18" class="lead-row-menu__icon" />
                  Reject…
                </button>
              </div>
              </v-menu>
            </span>
          </div>
        </template>
        <template #no-data>
          <TableFilterEmpty
            :noun="isBuyer ? 'leads' : 'purchased leads'"
            :unit="isBuyer ? 'lead' : 'purchased lead'"
            :filtered="activeFilterCount > 0"
            empty-icon="mdi-account-multiple-outline"
            :empty-title="isBuyer ? 'No leads yet' : 'No purchased leads yet'"
            @reset="resetFilters"
          />
        </template>
        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="total"
            :items-per-page="itemsPerPage"
            :items-per-page-options="[100, 200, 500]"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <ReviewPresetDialog
      v-model="presetOpen"
      :lead="presetLead"
      @created="onPresetCreated"
    />
  </div>
</template>

<script setup lang="ts">
import { stamp } from '@/dates'
import { allowExport } from '@/exports'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiPost } from '@/api'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import LeadDetailDialog from '@/components/LeadDetailDialog.vue'
import ReviewPresetDialog from '@/components/ReviewPresetDialog.vue'
import StatusChip from '@/components/StatusChip.vue'
import CollapsibleFilterPanel from '@/components/ui/CollapsibleFilterPanel.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import TableCardToolbar from '@/components/ui/TableCardToolbar.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { countFilledFilters } from '@/filterCount'
import { prepareTableHeaders } from '@/tableHeaders'
import { copyTextFromExportCell } from '@/tableCellCopy'
import { useCompactTableActions, useFilterPanelCollapse } from '@/viewport'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { showErrorToast, showToast } from '@/composables/useToast'
import { askAdminApprove, askRequestAgain, canRequestAgain, requestAgain } from '@/leadActions'
import { downloadCsv } from '@/csv'
import {
  trafficColor,
  trafficIcon,
  trafficLabel,
  trafficSources,
  verticalColor,
  verticalIcon,
  verticalLabel,
  verticals,
} from '@/marketOptions'
import {
  leadDisplayId,
  orderDisplayId,
} from '@/orderDisplay'
import { replacePageQuery, sameQuery } from '@/pageQuery'
import { type PeriodChoice } from '@/purchases'
import { browserZone, zonedRange } from '@/zonedPeriod'
import {
  applyLeadsTableShareFromQuery,
  assistQuery,
  leadsTableShareToQuery,
  defaultPeriod,
  periodFromToken,
  periodToToken,
  shouldDeferTableShareAssist,
  zoneFromLink,
} from '@/tableViewShare'
import { HIDDEN_CONTACT, useLeadStore, type CabinetLead, type LeadListQuery } from '@/stores/leads'
import { useMarketStore, type OrderRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useTableListLayout } from '@/composables/useTableListLayout'

const EXPIRED_HINT = 'Nobody bought this lead in time, it left the stock'
const EXPORT_PAGE = 2000

type LeadTableRow = CabinetLead & { vertical: string }

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const leadStore = useLeadStore()
const market = useMarketStore()
const isBuyer = computed(() => session.payload?.user?.role === 'buyer')
const isPartner = computed(() => session.payload?.user?.role === 'partner')
const compactTableActions = useCompactTableActions()
const pageReady = ref(false)
const { tableListLayoutClass } = useTableListLayout()

const listError = ref('')
useLoadErrorToast(
  listError,
  () => { void reloadList() },
)
const pageTitle = computed(() => (session.payload?.user?.role === 'admin' ? 'Leads' : 'My leads'))
const filterLeadId = ref('')
/** Set from /leads?order= when opened from My orders; not shown in Lead ID field. */
const routeOrderFilter = ref('')

const page = ref(1)
const itemsPerPage = ref(100)

const filterVerticals = ref<string[]>([])
const filterCountries = ref<string[]>([])
const filterTraffics = ref<string[]>([])
const filterStatuses = ref<string[]>([])
const filterPhone = ref('')
const filterName = ref('')
const filterEmail = ref('')
const filterClientStatus = ref('')
const filterDeposit = ref<'yes' | 'no' | null>(null)
const filterPartner = ref<string | null>(null)
const filterAffiliate = ref<string | null>(null)
/** The date a lead was bought on; the last week by default, null is "all time". */
const period = ref<PeriodChoice | null>(defaultPeriod())
const periodModel = computed<PeriodChoice>(() => period.value ?? defaultPeriod())
/** The time zone the days of the filter are counted in. */
const zone = ref(browserZone)
const now = ref(Date.now())
const filterPanelCompact = useFilterPanelCollapse()
const advancedOpen = ref(false)

const depositFilterItems = [
  { title: 'Yes', value: 'yes' as const },
  { title: 'No', value: 'no' as const },
]

const statusFilterItems = [
  { title: 'In stock', value: 'in_stock' },
  { title: 'Sold', value: 'sold' },
  { title: 'Expired', value: 'expired' },
]

const advancedFiltersCount = computed(() => {
  if (isPartner.value) {
    return (filterDeposit.value ? 1 : 0)
      + filterStatuses.value.length
      + filterVerticals.value.length
      + filterTraffics.value.length
  }
  let count = filterStatuses.value.length
  if (filterPartner.value) {
    count += 1
  }
  if (filterAffiliate.value) {
    count += 1
  }
  if (filterPhone.value.trim() !== '') {
    count += 1
  }
  if (filterEmail.value.trim() !== '') {
    count += 1
  }
  return count
})

const activeFilterCount = computed(() => (
  countFilledFilters({
    leadId: filterLeadId.value,
    countries: filterCountries.value,
    statuses: filterStatuses.value,
    name: filterName.value,
    email: filterEmail.value,
    clientStatus: filterClientStatus.value,
    phone: filterPhone.value,
    period: periodToToken(period.value) === periodToToken(defaultPeriod()) && zone.value === browserZone ? '' : 'on',
  }) + advancedFiltersCount.value
))

watch(advancedFiltersCount, (count) => {
  if (count > 0) {
    advancedOpen.value = true
  }
}, { immediate: true })

const leadLine = computed(() => {
  const role = session.payload?.user?.role
  let line = 'Leads you mined'
  if (role === 'partner') line = 'Leads you purchased, client delivery, and the statuses from your CRM.'
  else if (role === 'admin') line = leadScope.value === 'review' ? 'Leads with no preset, waiting for an admin' : 'Leads of this organization'
  if (routeOrderFilter.value !== '') {
    return `${line} Filtered by order ${orderDisplayId(routeOrderFilter.value)}.`
  }
  if (filterLeadId.value.trim() !== '') {
    return `${line} Filtered by lead ${filterLeadId.value.trim()}.`
  }
  return line
})

const LEADS_FILTER_QUERY_KEYS = ['view', 'order', 'lid', 'fv', 'fc', 'ft', 'fst', 'fph', 'fnm', 'fem', 'fcs', 'fdp', 'per', 'tz'] as const

function filterQuery(): Record<string, string> {
  return leadsTableShareToQuery({
    orderFilter: routeOrderFilter.value,
    leadId: filterLeadId.value,
    verticals: filterVerticals.value,
    countries: filterCountries.value,
    traffics: filterTraffics.value,
    statuses: filterStatuses.value,
    phone: filterPhone.value,
    name: filterName.value,
    email: filterEmail.value,
    clientStatus: filterClientStatus.value,
    deposit: filterDeposit.value,
    period: periodToToken(period.value),
    timeZone: zone.value,
  })
}

function currentPageQuery(): Record<string, string> {
  return {
    ...filterQuery(),
    ...assistQuery(session.payload?.user),
  }
}

function publishPageQuery(): void {
  if (!pageReady.value || session.loading) {
    return
  }
  if (shouldDeferTableShareAssist(session.payload?.user, route.query)) {
    return
  }
  replacePageQuery(router, route, currentPageQuery())
}

function applyLeadsTableShareLink(): void {
  if (shouldDeferTableShareAssist(session.payload?.user, route.query)) {
    return
  }
  const state = {
    orderFilter: '',
    leadId: '',
    verticals: [] as string[],
    countries: [] as string[],
    traffics: [] as string[],
    statuses: [] as string[],
    phone: '',
    name: '',
    email: '',
    clientStatus: '',
    deposit: null as 'yes' | 'no' | null,
    period: '',
    timeZone: '',
  }
  if (!applyLeadsTableShareFromQuery(route.query, state)) {
    return
  }
  routeOrderFilter.value = state.orderFilter
  filterLeadId.value = state.leadId
  filterVerticals.value = state.verticals
  filterCountries.value = state.countries
  filterTraffics.value = state.traffics
  filterStatuses.value = state.statuses
  filterPhone.value = state.phone
  filterName.value = state.name
  filterEmail.value = state.email
  filterClientStatus.value = state.clientStatus
  filterDeposit.value = state.deposit
  period.value = periodFromToken(state.period)
  zone.value = zoneFromLink(state.timeZone)
  page.value = 1
}

function routeFilterQuery(): Record<string, string> {
  const out: Record<string, string> = {}
  for (const key of LEADS_FILTER_QUERY_KEYS) {
    const value = route.query[key]
    if (typeof value === 'string' && value !== '') {
      out[key] = value
    }
  }
  return out
}

watch(
  () => [route.query, session.loading, session.payload?.user?.id, session.payload?.user?.role] as const,
  () => {
    if (session.loading || shouldDeferTableShareAssist(session.payload?.user, route.query)) {
      return
    }
    if (!sameQuery(routeFilterQuery(), filterQuery())) {
      applyLeadsTableShareLink()
    }
    pageReady.value = true
    publishPageQuery()
  },
  { immediate: true },
)

watch(
  [routeOrderFilter, filterLeadId, filterVerticals, filterCountries, filterTraffics, filterStatuses, filterPhone, filterName, filterEmail, filterClientStatus, filterDeposit, period, zone],
  () => {
    publishPageQuery()
  },
)
const detailOpen = ref(false)
const detailLead = ref<CabinetLead | null>(null)
const detailLoading = ref(false)
const detailError = ref('')
const detailRejectFlow = ref(false)
const acting = ref('')
const presetOpen = ref(false)
const presetLead = ref<CabinetLead | null>(null)

const isAdmin = computed(() => session.payload?.user?.role === 'admin')
const leadScope = ref<'all' | 'review'>('all')
const reviewCount = ref(0)
const scopeItems = computed(() => [
  { title: 'All leads', value: 'all' },
  { title: reviewCount.value > 0 ? `Review · ${reviewCount.value}` : 'Review', value: 'review' },
])
watch(leadScope, () => {
  restartList()
})

const verticalItems = computed(() => verticals.map((v) => ({ title: v.title, value: v.value })))

const partnerEmails = ref<string[]>([])
const affiliateEmails = ref<string[]>([])
const partnerFilterItems = computed(() => partnerEmails.value.map((email) => ({ title: email, value: email })))
const affiliateFilterItems = computed(() => affiliateEmails.value.map((email) => ({ title: email, value: email })))

const headers = computed(() => {
  const rows: { title: string; key: string; sortable?: boolean; width?: number; align?: 'start' | 'center' | 'end' }[] = [
    { title: 'Lead ID', key: 'leadId', sortable: false },
    { title: 'Vertical', key: 'vertical' },
    { title: 'Country', key: 'country' },
    { title: 'Traffic source', key: 'trafficSource' },
    { title: 'First name', key: 'firstName' },
    { title: 'Last name', key: 'lastName' },
    { title: 'Phone', key: 'phone' },
    { title: 'Email', key: 'email', width: 232 },
    { title: 'IP', key: 'ip' },
  ]
  if (isAdmin.value) {
    rows.push(
      { title: 'Affiliate', key: 'buyerEmail' },
      { title: 'Partner', key: 'sellerEmail' },
      { title: 'Day inject', key: 'liveInject', align: 'center' },
    )
  }
  if (isPartner.value) {
    rows.push(
      { title: 'Delivery', key: 'partnerDelivery', align: 'center' },
      { title: 'Client status', key: 'clientStatus' },
      { title: 'Deposit', key: 'clientDeposit', align: 'center' },
    )
  } else {
    rows.push(
      { title: 'Status', key: 'status', align: 'center' },
    )
  }
  rows.push(
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  )
  return prepareTableHeaders(rows, {
    leadId: 108,
    vertical: 100,
    country: 112,
    trafficSource: 124,
    firstName: 100,
    lastName: 100,
    phone: 112,
    email: 200,
    ip: 120,
    buyerEmail: 160,
    sellerEmail: 160,
    liveInject: 128,
    partnerDelivery: 108,
    clientStatus: 116,
    clientDeposit: 96,
    status: 100,
    actions: compactTableActions.value ? 56 : 168,
  })
})

const statusLabels: Record<string, string> = {
  new: 'New',
  sold: 'Sold',
  in_stock: 'In stock',
  expired: 'Expired',
  removed: 'Expired',
}


function liveInjectHint(item: CabinetLead): string | undefined {
  if (item.liveInjectStatus === 'published' && item.status === 'in_stock') {
    return 'Published, but still in stock — order may not have matched yet.'
  }
  if (item.liveInjectStatus === 'failed') {
    return 'Error while selling into the day order.'
  }
  if (item.liveInjectStatus === 'scheduled' && item.liveInjectDueAt) {
    return `Scheduled for ${stamp(item.liveInjectDueAt)}`
  }
  return undefined
}

function statusLabel(value: string): string {
  return statusLabels[value] ?? value.charAt(0).toUpperCase() + value.slice(1)
}

function resolveLeadVertical(
  lead: CabinetLead,
  orderById: Map<string, OrderRow>,
  presetVertical: Map<string, string>,
): string {
  const orderId = lead.orderId
  if (orderId) {
    const order = orderById.get(orderId)
    if (order) {
      const fromOrder = order.vertical || presetVertical.get(order.presetId) || ''
      if (fromOrder !== '') {
        return fromOrder
      }
    }
  }
  return lead.vertical
}

const pageLeads = ref<CabinetLead[]>([])
const total = ref(0)
const listLoading = ref(false)
const sortBy = ref<{ key: string, order?: boolean | 'asc' | 'desc' }[]>([])
let listRequest = 0

function tableRows(leads: CabinetLead[]): LeadTableRow[] {
  const presetVertical = new Map(market.presets.map((preset) => [preset.id, preset.vertical]))
  const orderById = new Map(market.orders.map((order) => [order.id, order]))
  return leads.map((lead) => ({
    ...lead,
    vertical: resolveLeadVertical(lead, orderById, presetVertical),
  }))
}

const filtered = computed((): LeadTableRow[] => tableRows(pageLeads.value))

const serverOrder = computed(() => Object.fromEntries(headers.value.map((header) => [header.key, () => 0])))

const pageCount = computed(() => Math.max(1, Math.ceil(total.value / itemsPerPage.value)))

function listQuery(pageNumber: number, perPage: number): LeadListQuery {
  const range = period.value === null ? null : zonedRange(period.value, Date.now(), zone.value)
  const sort = sortBy.value[0]
  return {
    page: pageNumber,
    perPage,
    from: range?.from,
    to: range?.to,
    review: isAdmin.value && leadScope.value === 'review',
    lead: filterLeadId.value,
    order: routeOrderFilter.value,
    verticals: filterVerticals.value,
    countries: filterCountries.value,
    traffics: filterTraffics.value,
    statuses: filterStatuses.value,
    phone: filterPhone.value,
    name: filterName.value,
    email: filterEmail.value,
    clientStatus: filterClientStatus.value,
    deposit: filterDeposit.value,
    partner: filterPartner.value,
    affiliate: filterAffiliate.value,
    sort: sort?.key,
    direction: sort ? (sort.order === 'desc' ? 'desc' : 'asc') : undefined,
  }
}

async function reloadList(): Promise<void> {
  const request = ++listRequest
  listLoading.value = true
  listError.value = ''
  try {
    const result = await leadStore.loadPage(listQuery(page.value, itemsPerPage.value))
    if (request !== listRequest) {
      return
    }
    pageLeads.value = result.leads
    total.value = result.total
    reviewCount.value = result.reviewCount ?? 0
    partnerEmails.value = result.partners ?? []
    affiliateEmails.value = result.affiliates ?? []
    if (page.value > pageCount.value) {
      page.value = pageCount.value
    }
  } catch (error) {
    if (request === listRequest) {
      listError.value = error instanceof Error ? error.message : 'Failed to load leads'
    }
  } finally {
    if (request === listRequest) {
      listLoading.value = false
    }
  }
}

function restartList(): void {
  if (page.value !== 1) {
    page.value = 1
    return
  }
  void reloadList()
}

function resetFilters(): void {
  filterLeadId.value = ''
  routeOrderFilter.value = ''
  filterVerticals.value = []
  filterCountries.value = []
  filterTraffics.value = []
  filterStatuses.value = []
  filterPhone.value = ''
  filterName.value = ''
  filterEmail.value = ''
  filterClientStatus.value = ''
  filterDeposit.value = null
  filterPartner.value = null
  filterAffiliate.value = null
  period.value = defaultPeriod()
  zone.value = browserZone
  advancedOpen.value = false
}

function leadTableCellCopy(key: string, item: Record<string, unknown>): string | null {
  const lead = item as unknown as LeadTableRow
  switch (key) {
    case 'leadId':
      return leadDisplayId(lead.uuid)
    case 'vertical':
      return copyTextFromExportCell(lead.vertical ? verticalLabel(lead.vertical) : '')
    case 'country':
      return lead.country || null
    case 'trafficSource':
      return copyTextFromExportCell(lead.trafficSource ? trafficLabel(lead.trafficSource) : '')
    case 'firstName':
    case 'lastName':
    case 'phone':
    case 'email':
    case 'ip':
    case 'buyerEmail':
    case 'sellerEmail':
      return copyTextFromExportCell(String(lead[key as keyof LeadTableRow] ?? ''))
    case 'clientStatus':
      return lead.clientStatus || null
    default:
      return null
  }
}

function onDetailOpenChange(open: boolean): void {
  if (!open) {
    detailRejectFlow.value = false
  }
}

function leadCanConvert(lead: CabinetLead): boolean {
  if (lead.status !== 'sold' || lead.clientDeposit || lead.clientRejected || !session.can('leads.manage')) {
    return false
  }
  const role = session.payload?.user?.role
  return role === 'partner' || role === 'buyer' || role === 'admin'
}

function canCreatePreset(lead: CabinetLead): boolean {
  // Review queue only — not on All leads, even if a row still has an empty preset_id.
  return isAdmin.value
    && leadScope.value === 'review'
    && lead.status === 'in_stock'
    && !lead.presetId
    && Boolean(lead.vertical)
}

function openCreatePreset(lead: CabinetLead): void {
  presetLead.value = lead
  presetOpen.value = true
}

function onPresetCreated(result: { id?: string, stamped?: number }): void {
  const stamped = result.stamped ?? 0
  showToast(stamped > 0 ? `Preset created · ${stamped} leads stamped` : 'Preset created')
  void reloadList()
  void market.loadPresets()
}

async function copyWithLabel(value: string | null | undefined, label: string): Promise<void> {
  if (!value) {
    return
  }
  try {
    await navigator.clipboard.writeText(value)
    showToast(`${label} copied`)
  } catch {
    showToast('Copy unavailable. Open lead details to select the value.')
  }
}

async function copyLeadUuid(uuid: string): Promise<void> {
  await copyWithLabel(uuid, 'Lead UUID')
}

async function approveLeadRow(item: CabinetLead): Promise<void> {
  if (isAdmin.value && !(await askAdminApprove(item))) {
    return
  }
  acting.value = item.uuid
  try {
    await apiPost<{ lead: CabinetLead }>(`/leads/${item.uuid}/approve`, {})
    showToast('Lead approved')
    void reloadList()
    void session.load()
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'The lead was not approved')
  } finally {
    acting.value = ''
  }
}

function canRequest(item: CabinetLead): boolean {
  const model = item.orderId ? market.orders.find((order) => order.id === item.orderId)?.paymentModel : undefined
  return canRequestAgain(item, session.payload?.user?.role, model, session.can('leads.manage'))
}

async function requestLeadAgain(item: CabinetLead): Promise<void> {
  if (!(await askRequestAgain())) {
    return
  }
  acting.value = item.uuid
  try {
    await requestAgain(item.uuid)
    showToast('The lead is waiting for your decision again')
    void reloadList()
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'The lead was not requested again')
  } finally {
    acting.value = ''
  }
}

function openLeadReject(item: CabinetLead): void {
  void openLead(item, { reject: true })
}

async function openLead(item: CabinetLead, options?: { reject?: boolean }): Promise<void> {
  detailRejectFlow.value = options?.reject ?? false
  detailOpen.value = true
  detailLead.value = null
  detailError.value = ''
  detailLoading.value = true
  const lead = await leadStore.loadOne(item.uuid)
  detailLoading.value = false
  if (lead === null) {
    detailError.value = 'Lead was not loaded'
    return
  }
  detailLead.value = lead
}

function onLeadConverted(lead: CabinetLead): void {
  detailLead.value = lead
  void reloadList()
  void session.load()
}

async function exportCsv(): Promise<void> {
  if (!(await allowExport('leads', total.value))) {
    return
  }
  const rows: LeadTableRow[] = []
  try {
    for (let pageNumber = 1; (pageNumber - 1) * EXPORT_PAGE < total.value; pageNumber++) {
      const result = await leadStore.loadPage(listQuery(pageNumber, EXPORT_PAGE))
      rows.push(...tableRows(result.leads))
      if (result.leads.length < EXPORT_PAGE) {
        break
      }
    }
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Leads were not exported')
    return
  }
  const header = isAdmin.value
    ? ['Lead ID', 'Vertical', 'Country', 'Traffic source', 'First name', 'Last name', 'Phone', 'Email', 'IP', 'Affiliate', 'Partner', 'Day inject', 'Status']
    : ['Lead ID', 'Vertical', 'Country', 'Traffic source', 'First name', 'Last name', 'Phone', 'Email', 'IP', 'Status']
  downloadCsv('leads.csv', [header, ...rows.map(csvRow)])
}

function csvRow(lead: LeadTableRow): string[] {
  const row = [
    leadDisplayId(lead.uuid),
    lead.vertical ? verticalLabel(lead.vertical) : '',
    lead.country,
    lead.trafficSource ? trafficLabel(lead.trafficSource) : '',
    lead.firstName,
    lead.lastName,
    lead.phone,
    lead.email,
    lead.ip,
  ]
  if (isAdmin.value) {
    row.push(lead.buyerEmail ?? '', lead.sellerEmail ?? '')
    const inject = lead.liveInjectStatus
      ? [lead.liveInjectStatus, lead.liveInjectDueAt ? stamp(lead.liveInjectDueAt) : ''].filter(Boolean).join(' ')
      : '—'
    row.push(inject)
  }
  row.push(statusLabel(lead.status ?? ''))
  return row
}

async function loadMarketContext(): Promise<void> {
  if (isBuyer.value) {
    return
  }
  await Promise.all([market.loadPresets(), market.loadOrders()])
}

watch([filterVerticals, filterCountries, filterTraffics, filterStatuses, filterDeposit, filterPartner, filterAffiliate, period, zone, routeOrderFilter], () => {
  restartList()
}, { deep: true })

let textTimer: ReturnType<typeof setTimeout> | undefined
watch([filterLeadId, filterPhone, filterName, filterEmail, filterClientStatus], () => {
  clearTimeout(textTimer)
  textTimer = setTimeout(restartList, 300)
})

watch(page, () => {
  void reloadList()
})

watch([itemsPerPage, sortBy], () => {
  restartList()
}, { deep: true })

onMounted(() => {
  void reloadList()
  void loadMarketContext()
})
</script>

<style scoped>
.leads-scope {
  display: flex;
  margin: 0 0 8px;
}

.leads-filter-panel {
  margin-bottom: 16px;
}

.leads-filter-panel :deep(.ui-filter-panel__body) {
  display: grid;
  gap: 12px;
}

.leads-filters__toolbar {
  align-items: flex-end;
  display: flex;
  gap: 12px;
  min-width: 0;
}

.leads-filters__main {
  align-items: flex-end;
  display: grid;
  flex: 1 1 auto;
  gap: 12px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  min-width: 0;
}

.leads-filters__main.leads-filters__main--partner {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}

.leads-filters__bar {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  min-width: 0;
}

.leads-filters__toolbar-end {
  align-items: center;
  display: flex;
  flex: 0 0 auto;
  flex-wrap: nowrap;
  gap: 8px;
  height: var(--lm-control-height);
  padding-bottom: 1px;
}

.leads-filters__toolbar-end :deep(.ui-btn--ghost) {
  font-size: 14px;
  height: auto !important;
  min-height: var(--lm-control-height) !important;
  padding: 0 12px !important;
}

.leads-filters__badge {
  align-items: center;
  background: #3512bc;
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 11px;
  font-weight: 700;
  height: 18px;
  justify-content: center;
  margin-left: 6px;
  min-width: 18px;
  padding: 0 5px;
}

.leads-filters__advanced {
  align-items: flex-end;
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  min-width: 0;
  width: 100%;
}

.leads-filters__advanced.leads-filters__advanced--partner,
.leads-filters__advanced.leads-filters__advanced--admin {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.lead-order-filter-input {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.lead-id {
  color: #5c6078;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.lead-ip {
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.lead-hidden {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  gap: 4px;
}

.lead-email {
  display: inline-block;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  vertical-align: middle;
  white-space: nowrap;
}

.lead-inject {
  display: inline-flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 4px;
}

.lead-inject__due {
  font-size: 0.75rem;
}

.lead-entity {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.lead-table :deep(.v-data-table-footer) {
  display: none;
}

.lead-table :deep(tbody td .lead-actions) {
  flex-wrap: nowrap !important;
  white-space: nowrap;
  width: max-content;
}

.lead-actions {
  align-items: center;
  display: inline-flex;
  flex-direction: row;
  flex-wrap: nowrap;
  gap: 6px;
  justify-content: flex-end;
}

.lead-actions__create {
  flex: 0 0 auto;
  height: 32px;
  min-width: 0;
  padding-inline: 10px;
}

.lead-actions__menu {
  display: inline-flex;
  flex-shrink: 0;
  vertical-align: middle;
}

.lead-actions__icon {
  flex-shrink: 0;
}

.lead-actions__more {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #5c6078;
  cursor: pointer;
  display: inline-flex;
  flex-shrink: 0;
  height: 34px;
  justify-content: center;
  margin: 0;
  padding: 0;
  width: 28px;
}

.lead-actions__more:hover:not(:disabled),
.lead-actions__more:focus-visible:not(:disabled),
.lead-actions__more[aria-expanded='true'] {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.lead-actions__more:disabled {
  cursor: default;
  opacity: 0.38;
  pointer-events: none;
}

.lead-row-menu__list {
  background: #fff;
  border: 1px solid #e6e7f2;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgb(16 24 40 / 10%);
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 168px;
  padding: 6px;
}

.lead-row-menu__list > button {
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #070916;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  line-height: 20px;
  min-height: 36px;
  padding: 7px 12px;
  text-align: left;
  width: 100%;
}

.lead-row-menu__item {
  align-items: center;
  display: flex;
  gap: 8px;
}

.lead-row-menu__icon {
  color: #6b628a;
  flex-shrink: 0;
}

.lead-row-menu__list > button:hover:not(:disabled),
.lead-row-menu__list > button:focus-visible:not(:disabled) {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.lead-row-menu__list > button:hover:not(:disabled) .lead-row-menu__icon,
.lead-row-menu__list > button:focus-visible:not(:disabled) .lead-row-menu__icon {
  color: #3512bc;
}

.lead-row-menu__list > button:disabled {
  cursor: default;
  opacity: 0.5;
}

@media (max-width: 1280px) {
  .leads-filter-panel :deep(.ui-filter-panel__body) {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .leads-filters__toolbar {
    display: contents;
  }

  .leads-filters__main,
  .leads-filters__main.leads-filters__main--partner {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    order: 1;
    width: 100%;
  }

  .leads-filters__advanced,
  .leads-filters__advanced.leads-filters__advanced--partner,
  .leads-filters__advanced.leads-filters__advanced--admin {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    order: 2;
    width: 100%;
  }

  .leads-filters__main.leads-filters__main--partner > :last-child {
    grid-column: 1 / -1;
  }

  .leads-filters__bar {
    order: 3;
    width: 100%;
  }
}

@media (max-width: 767px) {
  .leads-filters__main,
  .leads-filters__main.leads-filters__main--partner {
    grid-template-columns: minmax(0, 1fr);
  }

  .leads-filters__advanced,
  .leads-filters__advanced.leads-filters__advanced--partner,
  .leads-filters__advanced.leads-filters__advanced--admin {
    grid-template-columns: minmax(0, 1fr);
  }

  .leads-filters__toolbar-end {
    order: 3;
    border-top: 1px solid #ece8ff;
    display: grid;
    gap: 8px;
    grid-template-columns: 1fr;
    height: auto;
    margin-left: 0;
    margin-top: 4px;
    padding-top: 12px;
    width: 100%;
  }

  .leads-filters__toolbar-end :deep(.ui-btn) {
    width: 100%;
  }
}
</style>

<style>
.lead-row-menu.v-overlay__content {
  background: transparent;
  border: 0;
  box-shadow: none;
  overflow: visible;
  padding: 0;
}
</style>