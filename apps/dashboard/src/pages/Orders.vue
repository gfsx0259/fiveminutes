<template>
  <div class="orders-page" :class="tableListLayoutClass">
    <div class="page-head">
      <div>
        <h1>{{ isPartner ? 'My orders' : 'Orders' }}</h1>
        <p v-if="isPartner">Day and stock orders you opened. Create new day orders from Buy leads.</p>
        <p v-else>Live day orders by rotation axes — or switch to Table for filters and export.</p>
      </div>
      <UiButton v-if="!isPartner && canManageOrders" icon="mdi-clipboard-text-outline" @click="show">Create</UiButton>
    </div>

    <OrderFormDialog v-if="!isPartner" v-model="open" :reload-orders="false" @created="refresh" />

    <div v-if="isAdmin" class="orders-view-tabs">
      <UiSegmented
        v-model="layout"
        variant="tabs"
        :items="layoutItems"
      />
    </div>

    <RotationPanel
      v-if="isAdmin && layout === 'tree'"
      class="orders-rotation"
      :day-filter="rotationDay"
      :status-filter="rotationStatus"
    >
      <template #actions>
        <div class="orders-rotation-tools">
          <UiSegmented
            v-model="rotationStatus"
            class="orders-rotation-status"
            aria-label="Status"
            :items="rotationStatusItems"
          />
          <UiSegmented
            v-model="rotationDay"
            class="orders-rotation-day"
            aria-label="Day"
            :items="rotationDayItems"
          />
        </div>
      </template>
    </RotationPanel>

    <template v-else>
    <CollapsibleFilterPanel
      class="orders-filter-panel"
      aria-label="Order filters"
      :active-count="activeFilterCount"
    >
      <template #mobile-actions>
        <UiButton variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
      </template>
      <div class="orders-filters__toolbar">
        <div class="orders-filters__main" :class="{ 'orders-filters__main--wide': isAdmin }">
          <UiLabeledField label="Order ID">
            <UiInput v-model="filterOrderId" class="orders-filter-order-id" placeholder="OR-… or uuid" />
          </UiLabeledField>
          <UiLabeledField label="Scope">
            <UiSelect v-model="filterScope" :items="scopeItems" />
          </UiLabeledField>
          <UiLabeledField v-if="isAdmin" label="Partner">
            <UiSelect
              v-model="filterPartner"
              :items="partnerItems"
              placeholder="Any partner"
              empty-label="Any partner"
              searchable
              search-placeholder="Search partner"
              clearable
            />
          </UiLabeledField>
          <UiLabeledField label="Country">
            <CountryMultiSelect v-model="filterCountries" />
          </UiLabeledField>
          <UiLabeledField label="Payment model">
            <UiSelect
              v-model="filterPaymentModel"
              :items="paymentModels"
              placeholder="Any model"
              empty-label="Any model"
              clearable
            />
          </UiLabeledField>
        </div>
      </div>
      <div v-show="filterPanelCompact || advancedOpen" class="orders-filters__advanced">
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
        <UiLabeledField label="Type">
          <UiSelect
            v-model="filterOrderType"
            :items="orderTypeItems"
            placeholder="Any type"
            empty-label="Any type"
            clearable
          />
        </UiLabeledField>
      </div>
      <div class="orders-filters__bar">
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
        <div v-if="!filterPanelCompact" class="orders-filters__toolbar-end">
          <UiButton
            variant="outline"
            :icon="advancedOpen ? 'mdi-chevron-up' : 'mdi-tune-variant'"
            @click="advancedOpen = !advancedOpen"
          >
            More filters
            <span v-if="advancedFiltersCount > 0" class="orders-filters__badge">{{ advancedFiltersCount }}</span>
          </UiButton>
          <UiButton class="filter-panel-reset" variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
        </div>
      </div>
    </CollapsibleFilterPanel>

    <UiTableCard title="Orders">
      <template #actions>
        <TableCardToolbar
          hide-refresh
          :export-disabled="listedCount === 0 || !session.can('reports.export')"
          :extra-items="ordersMoreExtra"
          @export="exportCsv"
          @select="onOrdersMoreSelect"
        />
      </template>
      <UiDataTable
        v-model:page="tablePage"
        v-model:items-per-page="tablePerPage"
        class="orders-table"
        :headers="headers"
        :items="filteredOrders"
        :loading="market.loading"
        :items-per-page-options="[100, 200, 500]"
        item-value="id"
        hover
        fixed-header
        :cell-copy-value="orderTableCellCopy"
      >
        <template #item.id="{ item }">
          <span class="order-id">{{ orderDisplayId(item.id) }}</span>
        </template>
        <template #item.teamId="{ item }">
          <span class="order-team">{{ teamLabel(item) }}</span>
        </template>
        <template #item.openedBy="{ item }">
          <span class="order-opened-by" :title="item.openedBy || undefined">{{ item.openedBy || '—' }}</span>
        </template>
        <template #item.vertical="{ item }">
          <span class="order-entity">
            <v-icon :icon="verticalIcon(item.vertical)" :color="verticalColor(item.vertical)" size="18" />
            {{ verticalLabel(item.vertical) }}
          </span>
        </template>
        <template #item.geo="{ item }">
          <CountryPick :code="item.geo" label="name" />
        </template>
        <template #item.trafficSource="{ item }">
          <span class="order-entity">
            <v-icon :icon="trafficIcon(item.trafficSource)" :color="trafficColor(item.trafficSource)" size="18" />
            {{ trafficLabel(item.trafficSource) }}
          </span>
        </template>
        <template #item.paymentModel="{ item }">
          <ModelTag :model="item.paymentModel" />
        </template>
        <template #item.orderType="{ item }">
          <StatusChip
            :status="orderDelivery(item)"
            :label="orderTypeLabel(item)"
            :tone="orderDeliveryTone(item)"
          />
        </template>
        <template #item.whenDay="{ item }">
          <span class="order-when">{{ item.whenDay || '—' }}</span>
        </template>
        <template #item.supplied="{ item }">
          <StockVolumeBar
            :value="item.supplied"
            :max="item.volume"
            :parent="item.volume"
          />
        </template>
        <template #item.orderCostCents="{ item }">
          <v-tooltip v-if="item.stock && item.supplied > 0" location="top" text="Sum of per-lead prices (zone discounts apply on stock).">
            <template #activator="{ props: tip }">
              <span v-bind="tip" class="order-cost order-cost--hint">{{ orderCostLabel(item) }}</span>
            </template>
          </v-tooltip>
          <span v-else class="order-cost">{{ orderCostLabel(item) }}</span>
        </template>
        <template v-if="isAdmin" #item.liveInjectScheduled="{ item }">
          <span v-if="!item.stock && item.liveInjectScheduled">{{ item.liveInjectScheduled }}</span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template v-if="isAdmin" #item.liveInjectNextDueAt="{ item }">
          <span v-if="!item.stock && item.liveInjectNextDueAt" class="order-live-due">{{ stamp(item.liveInjectNextDueAt) }}</span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
        <template #item.status="{ item }">
          <div class="order-status">
            <StatusChip :status="item.status" />
            <div v-if="stoppedForBalance(item)" class="order-status__why">
              <span>{{ isPartner ? 'Stopped: the balance is empty' : 'Stopped: the partner\'s balance is empty' }}</span>
              <UiButton v-if="isPartner" size="sm" variant="outline" icon="mdi-wallet-plus-outline" @click="topUp">Top up</UiButton>
            </div>
          </div>
        </template>
        <template #item.partnerCompany="{ item }">
          <RouterLink
            v-if="item.partnerId"
            class="order-partner"
            :to="{ path: '/companies', query: { account: item.partnerId } }"
            :title="partnerTitle(item)"
            @click.stop
          >
            <v-icon icon="mdi-domain" size="16" />
            <span class="order-partner__text">
              <span>{{ partnerOf(item).name }}</span>
              <small v-if="partnerOf(item).who">({{ partnerOf(item).who }})</small>
            </span>
          </RouterLink>
          <span v-else>—</span>
        </template>
        <template #item.orderActions="{ item }">
          <div class="order-actions ui-table-cell-actions" @click.stop>
            <v-btn
              v-if="isPartner"
              class="order-actions__icon ui-table-cell-actions__btn"
              icon="mdi-format-list-bulleted"
              variant="text"
              size="small"
              :aria-label="`My leads for order ${orderDisplayId(item.id)}`"
              title="My leads"
              @click="goOrderLeads(item.id)"
            />
            <v-menu location="bottom end" content-class="order-row-menu">
              <template #activator="{ props: menuProps }">
                <button
                  type="button"
                  class="order-actions__more"
                  :disabled="acting === item.id"
                  :aria-label="`More actions for order ${orderDisplayId(item.id)}`"
                  title="More"
                  v-bind="menuProps"
                >
                  <v-icon icon="mdi-dots-horizontal" size="20" />
                </button>
              </template>
              <div class="order-row-menu__list">
                <button
                  v-if="isPartner"
                  type="button"
                  class="order-row-menu__item ui-table-cell-actions__menu-only"
                  @click="goOrderLeads(item.id)"
                >
                  <v-icon icon="mdi-format-list-bulleted" size="18" class="order-row-menu__icon" />
                  My leads
                </button>
                <button type="button" class="order-row-menu__item" @click="copyOrderUuid(item.id)">
                  <v-icon icon="mdi-identifier" size="18" class="order-row-menu__icon" />
                  Copy order UUID
                </button>
                <button
                  v-if="canMoveOrders"
                  type="button"
                  class="order-row-menu__item"
                  @click="openMove(item)"
                >
                  <v-icon icon="mdi-folder-move-outline" size="18" class="order-row-menu__icon" />
                  Move to team
                </button>
                <button
                  v-if="canManageOrders && canEdit(item)"
                  type="button"
                  class="order-row-menu__item"
                  @click="openEdit(item)"
                >
                  <v-icon icon="mdi-pencil-outline" size="18" class="order-row-menu__icon" />
                  Edit quantity and hours
                </button>
                <button
                  v-if="canManageOrders && item.status === 'in_progress'"
                  type="button"
                  class="order-row-menu__item"
                  :disabled="acting === item.id"
                  @click="act(item.id, 'pause')"
                >
                  <v-icon icon="mdi-pause-circle-outline" size="18" class="order-row-menu__icon" />
                  Pause
                </button>
                <button
                  v-if="canManageOrders && item.status === 'paused'"
                  type="button"
                  class="order-row-menu__item"
                  :disabled="acting === item.id"
                  @click="act(item.id, 'resume')"
                >
                  <v-icon icon="mdi-play-circle-outline" size="18" class="order-row-menu__icon" />
                  Resume
                </button>
                <button
                  v-if="canManageOrders && item.status !== 'finished'"
                  type="button"
                  class="order-row-menu__item"
                  :disabled="acting === item.id"
                  @click="act(item.id, 'finish')"
                >
                  <v-icon icon="mdi-flag-checkered" size="18" class="order-row-menu__icon" />
                  Finish
                </button>
              </div>
            </v-menu>
          </div>
        </template>
        <template #no-data>
          <TableFilterEmpty
            noun="orders"
            unit="order"
            :filtered="activeFilterCount > 0"
            empty-icon="mdi-clipboard-list-outline"
            @reset="resetFilters"
          />
        </template>
        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="listedCount"
            :items-per-page="itemsPerPage"
            :items-per-page-options="[100, 200, 500]"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>
    <OrderEditDialog
      v-if="editing"
      v-model="editOpen"
      :order="editing"
      @saved="refresh"
    />
    <OrderTeamDialog
      v-if="team.roster && moving"
      v-model="moveOpen"
      :roster="team.roster"
      :order-id="moving.id"
      :current="moving.teamId ?? null"
      @saved="onMoved"
    />
    </template>
  </div>
</template>

<script setup lang="ts">
import { stamp } from '@/dates'
import { allowExport } from '@/exports'
import { computed, onMounted, ref, watch } from 'vue'
import OrderEditDialog from '@/components/OrderEditDialog.vue'
import OrderTeamDialog from '@/components/OrderTeamDialog.vue'
import { BALANCE_PATH } from '@/funds'
import { rotationPartner } from '@/rotation'
import { useTeamStore } from '@/stores/team'
import { ACCOUNT_LEVEL, teamPath } from '@/team'
import { useRoute, useRouter } from 'vue-router'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import OrderFormDialog from '@/components/OrderFormDialog.vue'
import ModelTag from '@/components/ModelTag.vue'
import StatusChip from '@/components/StatusChip.vue'
import StockVolumeBar from '@/components/StockVolumeBar.vue'
import CollapsibleFilterPanel from '@/components/ui/CollapsibleFilterPanel.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import RotationPanel from '@/components/RotationPanel.vue'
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
import { countryName } from '@/countries'
import { exportTableCsv, cellToString } from '@/tableCsvExport'
import { countFilledFilters } from '@/filterCount'
import { prepareTableHeaders } from '@/tableHeaders'
import { tableCellCopyFromExport } from '@/tableCellCopy'
import { useCompactTableActions, useFilterPanelCollapse } from '@/viewport'
import {
  modelLabel,
  paymentModels,
  trafficColor,
  trafficIcon,
  trafficLabel,
  trafficSources,
  verticalColor,
  verticalIcon,
  verticalLabel,
  verticals,
} from '@/marketOptions'
import { dollars, wholeDollars } from '@/money'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { showErrorToast, showToast } from '@/composables/useToast'
import { orderDisplayId, orderWhenDay } from '@/orderDisplay'
import { replacePageQuery, sameQuery } from '@/pageQuery'
import { type PeriodChoice } from '@/purchases'
import { browserZone, dayIn, zonedRange } from '@/zonedPeriod'
import {
  applyOrdersTableShareFromQuery,
  assistQuery,
  ordersTableShareToQuery,
  defaultPeriod,
  periodFromToken,
  periodToToken,
  shouldDeferTableShareAssist,
  zoneFromLink,
} from '@/tableViewShare'
import {
  rotationDeliveryChip,
  type RotationDeliveryChip,
  type RotationOrder,
} from '@/rotation'
import { useMarketStore, type OrderRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useTableListLayout } from '@/composables/useTableListLayout'

const route = useRoute()
const router = useRouter()
const session = useSessionStore()

const market = useMarketStore()
const pageReady = ref(false)
const isPartner = computed(() => session.payload?.user?.role === 'partner')
const team = useTeamStore()
const canMoveOrders = computed(() => isPartner.value && Boolean(team.roster?.viewer.lead))
const moveOpen = ref(false)
const moving = ref<OrderRow | null>(null)
const editOpen = ref(false)
const editing = ref<OrderRow | null>(null)

function canEdit(item: OrderRow): boolean {
  return !item.stock && item.status !== 'finished'
}

function openEdit(item: OrderRow): void {
  editing.value = item
  editOpen.value = true
}

function stoppedForBalance(item: OrderRow): boolean {
  return item.status === 'paused' && item.pauseReason === 'balance'
}

function topUp(): void {
  void router.push({ path: BALANCE_PATH, query: { action: 'deposit' } })
}

function partnerOf(item: OrderRow): { name: string, who: string } {
  return rotationPartner(asRotationOrder(item))
}

function partnerTitle(item: OrderRow): string {
  const { name, who } = partnerOf(item)
  return who ? `Open ${name}. The order was opened by ${who}` : `Open ${name}`
}

function teamLabel(item: OrderRow): string {
  return teamPath(team.roster?.teams ?? [], item.teamId) || ACCOUNT_LEVEL
}

function openMove(item: OrderRow): void {
  moving.value = item
  moveOpen.value = true
}

async function onMoved(): Promise<void> {
  showToast('Order moved')
  await refresh()
}
const canManageOrders = computed(() => session.can('orders.manage'))
const isAdmin = computed(() => session.payload?.user?.role === 'admin')
const SHOW_LIVE_COLS_KEY = 'orders.showLiveColumns'
const showLiveColumns = ref(false)
try {
  showLiveColumns.value = localStorage.getItem(SHOW_LIVE_COLS_KEY) === '1'
} catch {
  /* ignore */
}
const ordersMoreExtra = computed(() => {
  if (!isAdmin.value) return []
  return [{
    id: 'toggle-live-columns',
    title: showLiveColumns.value ? 'Hide live columns' : 'Show live columns',
    icon: showLiveColumns.value ? 'mdi-eye-off-outline' : 'mdi-eye-outline',
  }]
})
function onOrdersMoreSelect(id: string): void {
  if (id !== 'toggle-live-columns') return
  showLiveColumns.value = !showLiveColumns.value
  try {
    localStorage.setItem(SHOW_LIVE_COLS_KEY, showLiveColumns.value ? '1' : '0')
  } catch {
    /* ignore */
  }
}
const compactTableActions = useCompactTableActions()
const open = ref(false)
const acting = ref('')
const actionError = ref('')

type OrdersLayout = 'table' | 'tree'
const layout = ref<OrdersLayout>('tree')
const layoutItems = [
  { title: 'Tree', value: 'tree' },
  { title: 'Table', value: 'table' },
]
type RotationDay = 'today' | 'tomorrow'
type RotationStatus = 'active' | 'all'
const rotationDay = ref<RotationDay>('today')
const rotationStatus = ref<RotationStatus>('active')
const rotationDayItems = [
  { title: 'Today', value: 'today' as const },
  { title: 'Tomorrow', value: 'tomorrow' as const },
]
const rotationStatusItems = [
  { title: 'Active', value: 'active' as const },
  { title: 'All', value: 'all' as const },
]
const { tableListLayoutClass } = useTableListLayout(computed(() => layout.value !== 'tree'))

const marketLoadError = computed(() => market.error)
useLoadErrorToast(marketLoadError, () => { void refresh() })

watch(actionError, (message) => {
  if (message) {
    showErrorToast(message)
  }
})

const page = ref(1)
const itemsPerPage = ref(100)

type OrderListScope = 'active' | 'past' | 'all'

const filterOrderId = ref('')
const filterScope = ref<OrderListScope>('active')
const filterVerticals = ref<string[]>([])
const filterCountries = ref<string[]>([])
const filterTraffics = ref<string[]>([])
const filterPaymentModel = ref<string | null>(null)
const filterPartner = ref<string | null>(null)
const filterOrderType = ref<'live' | 'stock' | null>(null)
/** The day an order is for; the last week by default, null is "all time". */
const period = ref<PeriodChoice | null>(defaultPeriod())
const periodModel = computed<PeriodChoice>(() => period.value ?? defaultPeriod())
/** The time zone the days of the filter are counted in. */
const zone = ref(browserZone)
const now = ref(Date.now())
const filterPanelCompact = useFilterPanelCollapse()
const advancedOpen = ref(false)

const scopeItems = [
  { title: 'Active', value: 'active' as const },
  { title: 'Past', value: 'past' as const },
  { title: 'All', value: 'all' as const },
]

const orderTypeItems = [
  { title: 'Live', value: 'live' as const },
  { title: 'Stock', value: 'stock' as const },
]

const advancedFiltersCount = computed(() => (
  filterVerticals.value.length
  + filterTraffics.value.length
  + (filterOrderType.value ? 1 : 0)
))

const activeFilterCount = computed(() => (
  countFilledFilters({
    orderId: filterOrderId.value,
    countries: filterCountries.value,
    period: periodToToken(period.value) === periodToToken(defaultPeriod()) && zone.value === browserZone ? '' : 'on',
    paymentModel: filterPaymentModel.value,
    partner: filterPartner.value,
    scope: filterScope.value === 'active' ? '' : filterScope.value,
  }) + advancedFiltersCount.value
))

watch(advancedFiltersCount, (count) => {
  if (count > 0) {
    advancedOpen.value = true
  }
}, { immediate: true })

const verticalItems = computed(() => verticals.map((v) => ({ title: v.title, value: v.value })))

type OrderTableRow = OrderRow & { whenDay: string, vertical: string }

const tableShown = computed(() => !isAdmin.value || layout.value === 'table')

function decorateOrder(row: OrderRow): OrderTableRow {
  return {
    ...row,
    vertical: row.vertical || '',
    partnerCompany: row.partnerCompany || row.partnerEmail,
    whenDay: orderWhenDay(row),
  }
}

const ordersForTable = computed((): OrderTableRow[] => market.orders.map(decorateOrder))

function ordersListQuery(pageNumber = page.value, perPage = itemsPerPage.value): string {
  const params = new URLSearchParams()
  params.set('scope', filterScope.value)
  if (period.value !== null) {
    const range = zonedRange(period.value, Date.now(), zone.value)
    params.set('from', range.first)
    params.set('to', range.last)
    if (range.last >= dayIn(Date.now(), zone.value)) {
      params.set('upcoming', '1')
    }
  } else {
    params.set('page', String(pageNumber))
    params.set('perPage', String(perPage))
  }
  const orderId = filterOrderId.value.trim()
  if (orderId !== '') params.set('q', orderId)
  if (filterVerticals.value.length > 0) params.set('vertical', filterVerticals.value.join(','))
  if (filterCountries.value.length > 0) params.set('geo', filterCountries.value.join(','))
  if (filterTraffics.value.length > 0) params.set('traffic', filterTraffics.value.join(','))
  if (filterPaymentModel.value) params.set('payment', filterPaymentModel.value)
  if (filterPartner.value) params.set('partner', filterPartner.value)
  if (filterOrderType.value === 'live') params.set('stock', '0')
  if (filterOrderType.value === 'stock') params.set('stock', '1')
  return params.toString()
}

const partnerItems = computed(() => market.orderPartners)

/** All time has no date bound, so the server returns one page. A dated range comes back whole. */
const serverPaged = computed(() => period.value === null)
const listedCount = computed(() => serverPaged.value ? market.ordersTotal : filteredOrders.value.length)
const tablePage = computed({
  get: () => (serverPaged.value ? 1 : page.value),
  set: (value: number) => {
    if (!serverPaged.value) {
      page.value = value
    }
  },
})
const tablePerPage = computed({
  get: () => (serverPaged.value ? -1 : itemsPerPage.value),
  set: (value: number) => {
    if (!serverPaged.value && value > 0) {
      itemsPerPage.value = value
    }
  },
})

const filteredOrders = computed(() => ordersForTable.value)

const pageCount = computed(() => Math.max(1, Math.ceil(listedCount.value / itemsPerPage.value)))

watch(filteredOrders, () => {
  if (page.value > pageCount.value) {
    page.value = pageCount.value
  }
})

const ORDERS_FILTER_QUERY_KEYS = ['view', 'layout', 'oid', 'scope', 'fv', 'fc', 'ft', 'fpm', 'otyp', 'per', 'tz'] as const

function filterQuery(): Record<string, string> {
  const query = ordersTableShareToQuery({
    orderId: filterOrderId.value,
    scope: filterScope.value,
    verticals: filterVerticals.value,
    countries: filterCountries.value,
    traffics: filterTraffics.value,
    paymentModel: filterPaymentModel.value,
    orderType: filterOrderType.value,
    period: periodToToken(period.value),
    timeZone: zone.value,
  })
  if (isAdmin.value && layout.value === 'table') {
    query.layout = 'table'
  }
  return query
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

function resetFilters(): void {
  filterOrderId.value = ''
  filterScope.value = 'active'
  filterVerticals.value = []
  filterCountries.value = []
  filterTraffics.value = []
  filterPaymentModel.value = null
  filterPartner.value = null
  filterOrderType.value = null
  period.value = defaultPeriod()
  zone.value = browserZone
  advancedOpen.value = false
}

function applyLayoutFromQuery(): void {
  if (!isAdmin.value) {
    layout.value = 'table'
    return
  }
  layout.value = route.query.layout === 'table' ? 'table' : 'tree'
}

function applyOrdersTableShareLink(): void {
  if (shouldDeferTableShareAssist(session.payload?.user, route.query)) {
    return
  }
  applyLayoutFromQuery()
  const state = {
    orderId: '',
    scope: 'active' as OrderListScope,
    verticals: [] as string[],
    countries: [] as string[],
    traffics: [] as string[],
    paymentModel: null as string | null,
    orderType: null as 'live' | 'stock' | null,
    period: '',
    timeZone: '',
  }
  if (!applyOrdersTableShareFromQuery(route.query, state)) {
    return
  }
  filterOrderId.value = state.orderId
  filterScope.value = state.scope
  filterVerticals.value = state.verticals
  filterCountries.value = state.countries
  filterTraffics.value = state.traffics
  filterPaymentModel.value = state.paymentModel
  filterOrderType.value = state.orderType
  period.value = periodFromToken(state.period)
  zone.value = zoneFromLink(state.timeZone)
  page.value = 1
}

function routeFilterQuery(): Record<string, string> {
  const out: Record<string, string> = {}
  for (const key of ORDERS_FILTER_QUERY_KEYS) {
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
      applyOrdersTableShareLink()
    } else {
      applyLayoutFromQuery()
    }
    pageReady.value = true
    publishPageQuery()
  },
  { immediate: true },
)

watch(
  [filterOrderId, filterScope, filterVerticals, filterCountries, filterTraffics, filterPaymentModel, filterOrderType, period, zone, layout],
  () => {
    publishPageQuery()
  },
)

function asRotationOrder(item: OrderRow): RotationOrder {
  return {
    id: item.id,
    stock: item.stock,
    serviceOn: item.serviceOn,
    volume: item.volume,
    supplied: item.supplied,
    status: item.status,
    partnerId: item.partnerId,
    partnerEmail: item.partnerEmail || '',
    partnerCompany: item.partnerCompany || '',
    openedBy: item.openedBy || '',
    timezone: item.timezone || 'UTC',
    opensAt: item.opensAt,
    closesAt: item.closesAt,
  }
}

function orderDelivery(item: OrderRow): RotationDeliveryChip {
  return rotationDeliveryChip(asRotationOrder(item))
}

function orderTypeLabel(item: OrderRow): string {
  const chip = orderDelivery(item)
  if (chip === 'live') return 'Live'
  if (chip === 'wait') return 'Wait'
  return 'Stock'
}

function orderDeliveryTone(item: OrderRow): string {
  const chip = orderDelivery(item)
  if (chip === 'live') return 'error'
  if (chip === 'wait') return 'lavender'
  return 'default'
}

async function rowsForExport(): Promise<OrderTableRow[]> {
  if (!serverPaged.value) {
    return filteredOrders.value
  }
  const rows: OrderTableRow[] = []
  const perPage = 500
  let total = market.ordersTotal
  for (let pageNumber = 1; (pageNumber - 1) * perPage < total; pageNumber += 1) {
    const result = await market.fetchOrders(ordersListQuery(pageNumber, perPage))
    rows.push(...result.orders.map(decorateOrder))
    total = result.total
    if (result.orders.length < perPage) break
  }
  return rows
}

async function exportCsv(): Promise<void> {
  if (!(await allowExport('orders', listedCount.value))) {
    return
  }
  exportTableCsv('orders.csv', headers.value, await rowsForExport(), orderExportCell)
}

function orderExportCell(key: string, item: OrderTableRow): string {
  switch (key) {
    case 'id':
      return orderDisplayId(item.id)
    case 'vertical':
      return verticalLabel(item.vertical)
    case 'geo':
      return countryName(item.geo)
    case 'trafficSource':
      return trafficLabel(item.trafficSource)
    case 'paymentModel':
      return modelLabel(item.paymentModel)
    case 'orderType':
      return orderTypeLabel(item)
    case 'whenDay':
      return item.whenDay || '—'
    case 'supplied':
      return `${item.supplied} / ${item.volume}`
    case 'orderCostCents':
      return orderCostLabel(item)
    case 'liveInjectScheduled':
      return !item.stock && item.liveInjectScheduled ? String(item.liveInjectScheduled) : '—'
    case 'liveInjectNextDueAt':
      return !item.stock && item.liveInjectNextDueAt ? stamp(item.liveInjectNextDueAt) : '—'
    case 'status':
      return item.status
    case 'teamId':
      return teamLabel(item)
    case 'openedBy':
      return item.openedBy || '—'
    case 'partnerCompany': {
      const { name, who } = partnerOf(item)
      return who ? `${name} (${who})` : name
    }
    default:
      return cellToString((item as unknown as Record<string, unknown>)[key])
  }
}

const orderTableCellCopy = tableCellCopyFromExport<OrderTableRow>(orderExportCell)

const partnerLeadColumns = [
  { title: 'Order ID', key: 'id', sortable: false, align: 'start' as const },
  { title: 'Vertical', key: 'vertical', align: 'start' as const },
  { title: 'Country', key: 'geo', align: 'start' as const },
  { title: 'Traffic source', key: 'trafficSource', align: 'start' as const },
  { title: 'Payment model', key: 'paymentModel', align: 'center' as const },
  { title: 'Type', key: 'orderType', align: 'center' as const },
  { title: 'Date', key: 'whenDay', align: 'center' as const },
  { title: 'Supplied', key: 'supplied', align: 'center' as const, width: '13rem' },
  { title: 'Order cost', key: 'orderCostCents', align: 'end' as const },
]

const orderColumnMins: Record<string, number> = {
  orderUuid: 108,
  vertical: 100,
  geo: 120,
  trafficSource: 128,
  paymentModel: 112,
  orderType: 88,
  whenDay: 108,
  supplied: 168,
  orderCostCents: 108,
  liveInjectScheduled: 108,
  liveInjectNextDueAt: 140,
  status: 100,
  orderActions: 88,
  teamId: 140,
  openedBy: 170,
  partnerCompany: 210,
}

const headers = computed(() => {
  const orderActionsMin = compactTableActions.value ? 56 : (isPartner.value ? 88 : 72)
  const actionMins = { ...orderColumnMins, orderActions: orderActionsMin }
  if (isPartner.value) {
    /* Status takes the place of Supplied, and the progress bar closes the row, next to the actions. */
    const supplied = partnerLeadColumns.find((column) => column.key === 'supplied')!
    return prepareTableHeaders([
      ...partnerLeadColumns.map((column) => (column.key === 'supplied' ? { title: 'Status', key: 'status', align: 'center' as const } : column)),
      { title: 'Team', key: 'teamId', align: 'start' as const },
      { title: 'Opened by', key: 'openedBy', align: 'start' as const },
      supplied,
      { title: '', key: 'orderActions', sortable: false, align: 'end' as const },
    ], actionMins)
  }
  const adminCols = isAdmin.value && showLiveColumns.value
    ? [
      { title: 'Live scheduled', key: 'liveInjectScheduled', align: 'center' as const },
      { title: 'Next live sale', key: 'liveInjectNextDueAt', align: 'center' as const },
    ]
    : []
  const partnerCol = isAdmin.value ? [{ title: 'Partner', key: 'partnerCompany', align: 'start' as const }] : []
  return prepareTableHeaders([
    partnerLeadColumns[0]!,
    ...partnerCol,
    ...partnerLeadColumns.slice(1),
    ...adminCols,
    { title: 'Status', key: 'status', align: 'center' as const },
    { title: '', key: 'orderActions', sortable: false, align: 'end' as const },
  ], actionMins)
})

function resolvedOrderCostCents(item: OrderRow): number | null {
  if (item.orderCostCents != null && item.orderCostCents > 0) {
    return item.orderCostCents
  }
  return null
}

function orderCostLabel(item: OrderRow): string {
  const cents = resolvedOrderCostCents(item)
  if (cents === null) {
    return '—'
  }
  return cents % 100 === 0 ? wholeDollars(cents / 100) : dollars(cents / 100)
}


async function refresh(): Promise<void> {
  if (!tableShown.value) {
    return
  }
  await market.loadOrders(ordersListQuery())
}

function show(): void {
  open.value = true
}

function goOrderLeads(orderId: string): void {
  void router.push({ path: '/leads', query: { order: orderId } })
}

async function copyOrderUuid(orderId: string): Promise<void> {
  try {
    await navigator.clipboard.writeText(orderId)
    showToast('Order UUID copied')
  } catch {
    showToast('Copy unavailable')
  }
}

const orderActionToasts: Record<'pause' | 'resume' | 'finish', string> = {
  pause: 'Order paused',
  resume: 'Order resumed',
  finish: 'Order finished',
}

async function act(id: string, action: 'pause' | 'resume' | 'finish'): Promise<void> {
  acting.value = id
  actionError.value = ''
  try {
    await market.actOrder(id, action, false)
    await refresh()
    showToast(orderActionToasts[action])
  } catch (error) {
    actionError.value = error instanceof Error ? error.message : 'The status was not changed'
  } finally {
    acting.value = ''
  }
}

watch(
  [pageReady, layout, filterScope, filterVerticals, filterCountries, filterTraffics, filterPaymentModel, filterOrderType, filterPartner, period, zone],
  () => {
    if (!pageReady.value || !tableShown.value) {
      return
    }
    if (page.value !== 1) {
      page.value = 1
      if (serverPaged.value) {
        return
      }
    }
    void refresh()
  },
  { immediate: true },
)

watch([page, itemsPerPage], () => {
  if (!pageReady.value || !tableShown.value || !serverPaged.value) {
    return
  }
  void refresh()
})

let orderIdTimer: ReturnType<typeof setTimeout> | undefined
watch(filterOrderId, () => {
  clearTimeout(orderIdTimer)
  orderIdTimer = setTimeout(() => {
    if (!pageReady.value || !tableShown.value) {
      return
    }
    if (page.value !== 1) {
      page.value = 1
      if (serverPaged.value) {
        return
      }
    }
    void refresh()
  }, 300)
})

onMounted(() => {
  if (isPartner.value) {
    void team.load()
  }
})
</script>

<style scoped>
.order-status {
  align-items: center;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.order-status__why {
  align-items: center;
  color: #b7791f;
  display: flex;
  flex-direction: column;
  font-size: 12px;
  gap: 6px;
  line-height: 1.3;
  text-align: center;
}

.order-partner {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  gap: 6px;
  max-width: 100%;
  min-width: 0;
  text-decoration: none;
}

.order-partner:hover .order-partner__text > span {
  text-decoration: underline;
}

.order-partner__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.order-partner__text > span {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.order-partner__text small {
  color: var(--lm-muted);
  font-size: 11.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.orders-view-tabs {
  display: flex;
  margin-bottom: 8px;
}

.orders-rotation {
  margin-top: 0;
}

.orders-rotation :deep(.ui-table-card__head) {
  margin-bottom: 16px;
}

.orders-rotation-tools {
  align-items: center;
  display: inline-flex;
  flex: 0 0 auto;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: flex-end;
}

.orders-rotation-day,
.orders-rotation-status {
  flex: 0 0 auto;
}

.orders-rotation-day :deep(.ui-segmented__item),
.orders-rotation-status :deep(.ui-segmented__item) {
  padding-inline: 16px;
}

.orders-rotation-tools :deep(.ui-btn) {
  flex: 0 0 auto;
  height: 36px;
}

@media (max-width: 700px) {
  .orders-rotation :deep(.ui-table-card__head) {
    gap: 14px;
    justify-content: center;
    margin-bottom: 18px;
  }

  .orders-rotation :deep(.ui-table-card__title) {
    flex: 1 1 100%;
    justify-content: center;
    text-align: center;
  }

  .orders-rotation :deep(.ui-table-card__actions) {
    justify-content: center;
    margin-left: 0;
    padding-block: 4px 2px;
    width: 100%;
  }

  .orders-rotation-tools {
    justify-content: center;
    width: 100%;
  }
}

.orders-filter-panel {
  margin-bottom: 16px;
}

.order-team {
  font-weight: 600;
}

.order-opened-by {
  color: var(--lm-muted);
  display: inline-block;
  max-width: 170px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.orders-filter-panel :deep(.ui-filter-panel__body) {
  display: grid;
  gap: 12px;
}

.orders-filters__toolbar {
  align-items: flex-end;
  display: flex;
  gap: 12px;
  min-width: 0;
}

.orders-filters__main {
  align-items: flex-end;
  display: grid;
  flex: 1 1 auto;
  gap: 12px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  min-width: 0;
}

.orders-filters__main--wide {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}

.orders-filters__bar {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  min-width: 0;
}

.orders-filters__toolbar-end {
  align-items: center;
  display: flex;
  flex: 0 0 auto;
  flex-wrap: nowrap;
  gap: 8px;
  height: var(--lm-control-height);
  padding-bottom: 1px;
}

.orders-filters__toolbar-end :deep(.ui-btn--ghost) {
  font-size: 14px;
  height: auto !important;
  min-height: var(--lm-control-height) !important;
  padding: 0 12px !important;
}

.orders-filters__badge {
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

.orders-filters__advanced {
  align-items: flex-end;
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  min-width: 0;
  width: 100%;
}

.orders-filter-order-id {
  width: 100%;
}

.orders-table :deep(.v-data-table-footer) {
  display: none;
}

.orders-table :deep(tbody td .order-actions) {
  flex-flow: row nowrap !important;
  white-space: nowrap;
  width: max-content;
}

@media (max-width: 1280px) {
  .orders-filter-panel :deep(.ui-filter-panel__body) {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .orders-filters__toolbar {
    display: contents;
  }

  .orders-filters__main {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    order: 1;
    width: 100%;
  }

  .orders-filters__advanced {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    order: 2;
  }

  .orders-filters__bar {
    order: 3;
    width: 100%;
  }
}

@media (max-width: 767px) {
  .orders-filters__main {
    grid-template-columns: minmax(0, 1fr);
  }

  .orders-filters__advanced {
    grid-template-columns: minmax(0, 1fr);
  }
}

.order-actions {
  align-items: center;
  display: inline-flex;
  flex-wrap: nowrap;
  gap: 2px;
  justify-content: flex-end;
}

.order-actions__icon {
  flex-shrink: 0;
}

.order-actions__more {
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

.order-actions__more:hover:not(:disabled),
.order-actions__more:focus-visible:not(:disabled),
.order-actions__more[aria-expanded='true'] {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.order-actions__more:disabled {
  cursor: default;
  opacity: 0.38;
  pointer-events: none;
}

.order-row-menu__list {
  background: #fff;
  border: 1px solid #e6e7f2;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgb(16 24 40 / 10%);
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 148px;
  padding: 6px;
}

.order-row-menu__list > button {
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

.order-row-menu__item {
  align-items: center;
  display: flex;
  gap: 8px;
}

.order-row-menu__icon {
  color: #6b628a;
  flex-shrink: 0;
}

.order-row-menu__list > button:hover:not(:disabled),
.order-row-menu__list > button:focus-visible:not(:disabled) {
  background: #efecff;
  color: #3512bc;
  outline: none;
}

.order-row-menu__list > button:hover:not(:disabled) .order-row-menu__icon,
.order-row-menu__list > button:focus-visible:not(:disabled) .order-row-menu__icon {
  color: #3512bc;
}

.order-row-menu__list > button:disabled {
  cursor: default;
  opacity: 0.5;
}

.order-id {
  color: #5c6078;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.order-entity {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.order-cost {
  color: #070916;
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.order-when {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

</style>

<style>
.order-row-menu.v-overlay__content {
  background: transparent;
  border: 0;
  box-shadow: none;
  overflow: visible;
  padding: 0;
}
</style>