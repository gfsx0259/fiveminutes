<template>
  <div class="admin-stock">
    <div class="page-head">
      <div>
        <h1>Stock</h1>
        <p>Leads nobody bought yet. They stay on sale for {{ minutesText(policy.horizonMinutes) }} and get cheaper as they age.</p>
      </div>
    </div>
    <div class="admin-stock__figures">
      <StatGrid :count="5">
        <StatCard
          icon="mdi-package-variant-closed"
          label="Leads in stock"
          :value="totals.leads.toLocaleString('en-US')"
          :note="`In ${countText(totals.lots, 'lot', 'lots')}`"
          :hint="`Unsold leads younger than ${minutesText(policy.horizonMinutes)}. The first ${liveText} they wait for day orders only.`"
          :dense="mobile"
        />
        <StatCard
          icon="mdi-cash-multiple"
          label="Shelf value"
          tone="success"
          :value="dollars(totals.valueCents / 100)"
          note="At today's zone prices"
          hint="What partners would pay for every visible lead right now. Live leads and hidden lots are not counted."
          :dense="mobile"
        />
        <StatCard
          icon="mdi-clock-alert-outline"
          :label="`Leaving within ${minutesText(LEAVING_WINDOW_MINUTES)}`"
          tone="warning"
          :value="totals.leaving.toLocaleString('en-US')"
          :note="totals.leaving ? `${dollars(totals.leavingValueCents / 100)} of shelf value` : 'Nothing about to leave'"
          :hint="`Leads older than ${minutesText(leavingFrom)}. At ${minutesText(policy.horizonMinutes)} they leave stock unsold.`"
          :pressed="age === LEAVING"
          :quiet="totals.leaving === 0"
          :dense="mobile"
          @click="toggleAge(LEAVING)"
        />
        <StatCard
          icon="mdi-eye-off-outline"
          label="Hidden"
          tone="info"
          :value="totals.offLeads.toLocaleString('en-US')"
          :note="totals.offLots ? `In ${countText(totals.offLots, 'lot', 'lots')}` : 'Every lot is visible'"
          hint="Leads in lots you hid from partners. They stay off Buy Stock until you show them again."
          :pressed="sale === 'off'"
          :quiet="totals.offLeads === 0"
          :dense="mobile"
          @click="sale = sale === 'off' ? null : 'off'"
        />
        <StatCard
          icon="mdi-cart-check"
          label="Sold from stock"
          :value="totals.sold.toLocaleString('en-US')"
          note="From these lots"
          :dense="mobile"
        />
      </StatGrid>
    </div>

    <div class="admin-stock__grid">
      <StockAgeCard :rows="ageSlices" :horizon-minutes="policy.horizonMinutes" :active="age" @pick="toggleAge" />
      <StockBreakdown
        v-model:by="groupBy"
        :stats="stocked"
        :segments="segments"
        :active="breakdownActive"
        :supplier-names="supplierNames"
        @pick="pickGroup"
      />
    </div>

    <div class="admin-stock__grid">
      <StockSuppliers :rows="quality" :old-from="oldFrom" />
      <UiCard title="Who could buy the leads leaving soon" subtitle="Partner matching for leaving leads comes next — lots and age already use live stock.">
        <UiEmpty
          icon="mdi-account-multiple-outline"
          title="No partner matches yet"
          text="When leads are leaving soon, matching partners for those lots will show up here."
          compact
          plain
        />
      </UiCard>
    </div>

    <UiTableCard :title="`Lots · ${filtered.length.toLocaleString('en-US')}`">
      <template #actions>
        <UiSearch v-model="search" placeholder="Supplier, country or vertical" class="admin-stock__search" />
        <UiFilterMenu :count="menuCount" @reset="resetFilters">
          <UiLabeledField label="Country">
            <UiSelect v-model="countries" :items="countryItems" placeholder="All countries" empty-label="All countries" multiple clearable>
              <template #option="{ item }">
                <CountryPick :code="String(item.value)" label="name" />
              </template>
            </UiSelect>
          </UiLabeledField>
          <UiLabeledField label="Supplier">
            <UiSelect v-model="supplier" :items="supplierItems" placeholder="All suppliers" empty-label="All suppliers" searchable search-placeholder="Search supplier" clearable />
          </UiLabeledField>
          <UiLabeledField label="Vertical">
            <UiSelect v-model="vertical" :items="verticalItems" placeholder="All verticals" empty-label="All verticals" clearable />
          </UiLabeledField>
          <UiLabeledField label="Payment model">
            <UiSelect v-model="model" :items="modelItems" placeholder="Any model" empty-label="Any model" clearable />
          </UiLabeledField>
          <UiLabeledField label="Sale">
            <UiSelect v-model="sale" :items="saleItems" placeholder="Visible and hidden" empty-label="Visible and hidden" clearable />
          </UiLabeledField>
          <UiLabeledField label="Age">
            <UiSelect v-model="age" :items="ageItems" placeholder="Any age" empty-label="Any age" clearable />
          </UiLabeledField>
        </UiFilterMenu>
      </template>

      <UiFilterChips :items="chips" @remove="removeChip" @clear="resetFilters" />

      <div v-if="selectedStats.length" class="admin-stock__bulk">
        <span class="admin-stock__bulk-text"><b>{{ countText(selectedStats.length, 'lot', 'lots') }}</b> · {{ countText(selectedLeads, 'lead', 'leads') }} selected</span>
        <div class="admin-stock__bulk-actions">
          <UiButton variant="ghost" @click="selected = []">Clear</UiButton>
          <UiButton v-if="selectedStats.some((item) => !item.lot.onSale)" variant="outline" icon="mdi-storefront-outline" @click="setSale(selectedStats, true)">Show to partners</UiButton>
          <UiButton v-if="selectedStats.some((item) => item.lot.onSale)" variant="outline" icon="mdi-eye-off-outline" @click="setSale(selectedStats, false)">Hide from partners</UiButton>
          <UiButton icon="mdi-delete-clock-outline" @click="expireLots = selectedStats">Remove old leads</UiButton>
        </div>
      </div>

      <StockLotsTable
        v-model:selected="selected"
        :stats="filtered"
        :supplier-names="supplierNames"
        @sale="setSale"
        @expire="expireLots = $event"
      >
        <template #empty>
          <UiEmpty
            v-if="stocked.length === 0"
            icon="mdi-package-variant"
            title="Stock is empty"
            :text="`Leads that no order takes land here and stay on sale for ${minutesText(policy.horizonMinutes)}.`"
            compact
            plain
          />
          <UiEmpty
            v-else-if="age === LEAVING && menuCount === 1 && !search.trim()"
            icon="mdi-check-circle-outline"
            title="Nothing is about to leave stock"
            :text="`No lot has leads older than ${minutesText(leavingFrom)}.`"
            compact
            plain
          >
            <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Show all lots</UiButton>
          </UiEmpty>
          <UiEmpty
            v-else
            icon="mdi-filter-variant-remove"
            title="Nothing matches"
            text="No lots for these filters."
            compact
            plain
          >
            <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Reset filters</UiButton>
          </UiEmpty>
        </template>
      </StockLotsTable>
    </UiTableCard>

    <LotExpireDialog
      :lots="expireLots"
      :segments="segments"
      :horizon-minutes="policy.horizonMinutes"
      :now="now"
      :supplier-names="supplierNames"
      @close="expireLots = []"
      @done="onExpired"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { Model } from '@/desk'
import { api } from '@/api'
import LotExpireDialog from '@/components/admin/stock/LotExpireDialog.vue'
import StockAgeCard from '@/components/admin/stock/StockAgeCard.vue'
import StockBreakdown from '@/components/admin/stock/StockBreakdown.vue'
import StockLotsTable from '@/components/admin/stock/StockLotsTable.vue'
import StockSuppliers from '@/components/admin/stock/StockSuppliers.vue'
import {
  ageRows,
  countText,
  DEFAULT_POLICY,
  LEAVING,
  LEAVING_WINDOW_MINUTES,
  lotStatsFromApi,
  lotTitle,
  minutesText,
  oldFromMinutes,
  policyFromApi,
  segmentsOf,
  supplierQuality,
  type AdminStockLotDto,
  type GroupBy,
  type LotStats,
  type StockPolicy,
} from '@/components/admin/stock/stockView'
import CountryPick from '@/components/CountryPick.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { showToast } from '@/composables/useToast'
import { countryName } from '@/countries'
import { dollars } from '@/money'
import { replacePageQuery, sameQuery } from '@/pageQuery'
import type { ShelfAgePolicy } from '@/stores/market'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const { mobile } = useViewport()

const policy = ref<StockPolicy>(DEFAULT_POLICY)
const now = ref(Date.now())
const liveLots = ref<AdminStockLotDto[]>([])
const supplierNames = ref<Record<string, string>>({})
const loadError = ref('')
useLoadErrorToast(loadError, () => loadStock())
const loading = ref(false)
const search = ref('')
const countries = ref<string[]>([])
const supplier = ref<string | null>(null)
const vertical = ref<string | null>(null)
const model = ref<Model | null>(null)
const sale = ref<'on' | 'off' | null>(null)
const age = ref<string | null>(null)
const groupBy = ref<GroupBy>('country')
const selected = ref<string[]>([])
const expireLots = ref<LotStats[]>([])
let clock: ReturnType<typeof setInterval> | undefined

const segments = computed(() => segmentsOf(policy.value))
const leavingFrom = computed(() => segments.value.find((segment) => segment.id === LEAVING)?.fromMinutes ?? policy.value.horizonMinutes)
const liveText = computed(() => {
  const live = policy.value.zones.find((zone) => !zone.onShelf)
  return live?.toMinutes ? minutesText(live.toMinutes) : 'minutes'
})

const stats = computed(() => liveLots.value.map((lot) => lotStatsFromApi(lot, segments.value)))
const stocked = computed(() => stats.value.filter((item) => item.count > 0))
const ageSlices = computed(() => ageRows(segments.value, stocked.value))

const oldFrom = computed(() => oldFromMinutes(policy.value))
const quality = computed(() => supplierQuality(stocked.value, oldFrom.value, now.value))

const totals = computed(() => {
  const sum = { leads: 0, lots: 0, valueCents: 0, leaving: 0, leavingValueCents: 0, offLeads: 0, offLots: 0, sold: 0 }
  for (const item of stocked.value) {
    sum.leads += item.count
    sum.lots += 1
    sum.leaving += item.leaving
    sum.sold += item.lot.soldFromStock
    if (item.lot.onSale) {
      sum.valueCents += item.valueCents
      sum.leavingValueCents += item.leavingValueCents
    } else {
      sum.offLeads += item.count
      sum.offLots += 1
    }
  }
  return sum
})

function sliceCount(item: LotStats, id: string): number {
  return item.slices.find((slice) => slice.segment.id === id)?.count ?? 0
}

const filtered = computed(() => {
  const needle = search.value.trim().toLowerCase()
  const list = stocked.value.filter((item) => {
    const lot = item.lot
    if (countries.value.length && !countries.value.includes(lot.country)) return false
    if (supplier.value && lot.buyerId !== supplier.value) return false
    if (vertical.value && lot.vertical !== vertical.value) return false
    if (model.value && lot.model !== model.value) return false
    if (sale.value === 'on' && !lot.onSale) return false
    if (sale.value === 'off' && lot.onSale) return false
    if (age.value && sliceCount(item, age.value) === 0) return false
    if (needle) {
      const haystack = [supplierNames.value[lot.buyerId] ?? '', lot.country, countryName(lot.country), lot.vertical, lot.model].join(' ').toLowerCase()
      if (!haystack.includes(needle)) return false
    }
    return true
  })
  const picked = age.value
  return picked ? list.sort((left, right) => sliceCount(right, picked) - sliceCount(left, picked)) : list.sort((left, right) => right.valueCents - left.valueCents)
})

const selectedStats = computed(() => {
  const ids = new Set(selected.value)
  return filtered.value.filter((item) => ids.has(item.lot.id))
})
const selectedLeads = computed(() => selectedStats.value.reduce((sum, item) => sum + item.count, 0))

const countryItems = computed(() => [...new Set(stocked.value.map((item) => item.lot.country))]
  .map((code) => ({ title: countryName(code), value: code }))
  .sort((left, right) => left.title.localeCompare(right.title)))
const supplierItems = computed(() => [...new Set(stocked.value.map((item) => item.lot.buyerId))]
  .map((id) => ({ title: supplierNames.value[id] ?? id, value: id }))
  .sort((left, right) => left.title.localeCompare(right.title)))
const verticalItems = computed(() => [...new Set(stocked.value.map((item) => item.lot.vertical))].sort().map((name) => ({ title: name, value: name })))
const modelItems = [{ title: 'CPL', value: 'CPL' }, { title: 'CPA', value: 'CPA' }]
const saleItems = [{ title: 'Visible', value: 'on' }, { title: 'Hidden', value: 'off' }]
const ageItems = computed(() => segments.value.map((segment) => ({ title: segment.id === LEAVING ? `Leaving within ${minutesText(LEAVING_WINDOW_MINUTES)}` : segment.title, value: segment.id })))

const menuCount = computed(() => countries.value.length + (supplier.value ? 1 : 0) + (vertical.value ? 1 : 0) + (model.value ? 1 : 0) + (sale.value ? 1 : 0) + (age.value ? 1 : 0))

const chips = computed(() => [
  ...(age.value ? [{ key: 'age', label: ageItems.value.find((item) => item.value === age.value)?.title ?? 'Age' }] : []),
  ...(sale.value ? [{ key: 'sale', label: sale.value === 'on' ? 'Visible' : 'Hidden' }] : []),
  ...countries.value.map((code) => ({ key: `country:${code}`, label: countryName(code) })),
  ...(supplier.value ? [{ key: 'supplier', label: supplierNames.value[supplier.value] ?? 'Supplier' }] : []),
  ...(vertical.value ? [{ key: 'vertical', label: vertical.value }] : []),
  ...(model.value ? [{ key: 'model', label: model.value }] : []),
])

const breakdownActive = computed(() => {
  if (groupBy.value === 'country') return countries.value.length === 1 ? countries.value[0] : null
  if (groupBy.value === 'supplier') return supplier.value
  return vertical.value
})

function toggleAge(id: string): void {
  age.value = age.value === id ? null : id
}

function pickGroup(by: GroupBy, key: string): void {
  if (by === 'country') countries.value = countries.value.length === 1 && countries.value[0] === key ? [] : [key]
  else if (by === 'supplier') supplier.value = supplier.value === key ? null : key
  else vertical.value = vertical.value === key ? null : key
}

function removeChip(key: string): void {
  if (key === 'age') age.value = null
  else if (key === 'sale') sale.value = null
  else if (key === 'supplier') supplier.value = null
  else if (key === 'vertical') vertical.value = null
  else if (key === 'model') model.value = null
  else if (key.startsWith('country:')) countries.value = countries.value.filter((code) => `country:${code}` !== key)
}

function resetFilters(): void {
  search.value = ''
  countries.value = []
  supplier.value = null
  vertical.value = null
  model.value = null
  sale.value = null
  age.value = null
}

async function setSale(lots: LotStats[], onSale: boolean): Promise<void> {
  const targets = lots.filter((item) => item.lot.onSale !== onSale)
  if (!targets.length) return
  try {
    const response = await api('/admin/stock/sale', {
      method: 'POST',
      body: JSON.stringify({
        lot_ids: targets.map((item) => item.lot.id),
        on_sale: onSale,
      }),
    })
    if (!response.ok) {
      showToast({ title: onSale ? 'Could not show lots' : 'Could not hide lots' })
      return
    }
    const ids = new Set(targets.map((item) => item.lot.id))
    liveLots.value = liveLots.value.map((lot) => (ids.has(lot.id) ? { ...lot, onSale } : lot))
    selected.value = []
    showToast({
      title: onSale
        ? `Showed ${countText(targets.length, 'lot', 'lots')} to partners`
        : `Hid ${countText(targets.length, 'lot', 'lots')} from partners`,
    })
  } catch {
    showToast({ title: onSale ? 'Could not show lots' : 'Could not hide lots' })
  }
}

async function onExpired(_preview: number, olderThanHours: number): Promise<void> {
  const lots = expireLots.value
  expireLots.value = []
  if (!lots.length) return
  try {
    const response = await api('/admin/stock/remove-old', {
      method: 'POST',
      body: JSON.stringify({
        lot_ids: lots.map((item) => item.lot.id),
        older_than_hours: olderThanHours,
      }),
    })
    if (!response.ok) {
      showToast({ title: 'Could not remove old leads' })
      return
    }
    const body = await response.json() as { removed?: number }
    const removed = typeof body.removed === 'number' ? body.removed : 0
    selected.value = []
    await loadStock()
    showToast({
      title: removed
        ? `Removed ${countText(removed, 'lead', 'leads')}`
        : 'No leads were that old',
    })
  } catch {
    showToast({ title: 'Could not remove old leads' })
  }
}

function queryAge(value: unknown): string | null {
  if (value === 'expiring') return LEAVING
  return typeof value === 'string' && segments.value.some((segment) => segment.id === value && segment.id !== LEAVING) ? value : null
}

function currentQuery(): Record<string, string> {
  const query: Record<string, string> = {}
  if (age.value) query.age = age.value === LEAVING ? 'expiring' : age.value
  if (sale.value) query.sale = sale.value
  if (supplier.value) query.supplier = supplier.value
  return query
}

function applyQuery(): void {
  age.value = queryAge(route.query.age)
  sale.value = route.query.sale === 'on' || route.query.sale === 'off' ? route.query.sale : null
  supplier.value = typeof route.query.supplier === 'string' ? route.query.supplier : null
}

watch(() => route.query, (query) => {
  if (!sameQuery(query, currentQuery())) applyQuery()
}, { immediate: true })

watch([age, sale, supplier], () => {
  replacePageQuery(router, route, currentQuery())
})

watch(filtered, (list) => {
  const visible = new Set(list.map((item) => item.lot.id))
  if (selected.value.some((id) => !visible.has(id))) selected.value = selected.value.filter((id) => visible.has(id))
})

async function loadStock(): Promise<void> {
  loading.value = true
  loadError.value = ''
  try {
    const response = await api('/admin/stock')
    if (!response.ok) {
      loadError.value = `Could not load stock (${response.status})`
      return
    }
    const body = await response.json() as {
      shelfAgePolicy?: ShelfAgePolicy
      lots?: AdminStockLotDto[]
    }
    const loaded = policyFromApi(body.shelfAgePolicy)
    if (loaded) policy.value = loaded
    const lots = Array.isArray(body.lots) ? body.lots : []
    liveLots.value = lots
    const names: Record<string, string> = {}
    for (const lot of lots) {
      if (lot.buyerId) names[lot.buyerId] = lot.buyerEmail || lot.buyerId
    }
    supplierNames.value = names
  } catch {
    loadError.value = 'Could not load stock'
    policy.value = DEFAULT_POLICY
    liveLots.value = []
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadStock()
  clock = setInterval(() => {
    now.value = Date.now()
  }, 60_000)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.admin-stock__figures {
  margin-bottom: 16px;
}

.admin-stock__grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin-bottom: 16px;
}

.admin-stock__search {
  width: 260px;
}

.admin-stock__bulk {
  align-items: center;
  background: #f6f4ff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  gap: 10px;
  margin-bottom: 12px;
  min-height: 52px;
  padding: 6px 8px 6px 14px;
}

.admin-stock__bulk-text {
  flex: 1;
  font-size: 13px;
  min-width: 0;
}

.admin-stock__bulk-actions {
  display: flex;
  flex: 0 0 auto;
  flex-wrap: wrap;
  gap: 6px;
  justify-content: flex-end;
}

@container (max-width: 560px) {
  .admin-stock__figures :deep(.stat-grid.stat-grid) {
    gap: 10px;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 1100px) {
  .admin-stock__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 900px) {
  .admin-stock__search {
    flex: 1;
    width: auto;
  }

  .admin-stock__bulk {
    align-items: stretch;
    flex-direction: column;
    padding: 10px 12px;
  }
}
</style>
