<template>
  <div class="presets-page" :class="tableListLayoutClass">
    <div class="page-head">
      <div>
        <h1>Presets</h1>
        <p>Matching criteria, vertical and model. Base price is the catalog minimum for day orders and the current stock buy price.</p>
      </div>
      <UiButton v-if="isAdmin" variant="outline" icon="mdi-plus" @click="show">Create</UiButton>
    </div>

    <FormDialog
      v-model="open"
      title="Create preset"
      hint="One preset = one payment model (CPL or CPA). Create a pair for the same segment if you need both."
      submit-label="Save"
      :error="formError"
      :loading="busy"
      @submit="create"
    >
      <UiField label="Country">
        <UiSelect v-model="country" :items="countries" placeholder="Country" searchable search-placeholder="Search country">
          <template #value="{ items }">
            <span v-if="items.length === 0">Country</span>
            <span v-else class="country-pick">
              <CountryFlag :code="String(items[0].value)" :size="16" />
              <span>{{ items[0].title }}</span>
            </span>
          </template>
          <template #option="{ item }">
            <CountryFlag :code="String(item.value)" :size="16" />
            <span>{{ item.title }}</span>
          </template>
        </UiSelect>
      </UiField>
      <UiField label="Vertical">
        <UiSelect v-model="vertical" :items="verticals" placeholder="Vertical" />
      </UiField>
      <UiField label="Traffic source">
        <UiSelect v-model="trafficSource" :items="trafficSources" placeholder="Traffic source" />
      </UiField>
      <UiField label="Payment model">
        <UiSelect v-model="paymentModel" :items="paymentModels" placeholder="CPL" />
      </UiField>
      <div class="ui-form__row">
        <UiField label="Age (optional)">
          <UiInput v-model="age" placeholder="* for empty age, or 25-34" />
        </UiField>
        <UiField label="Gender">
          <UiSelect v-model="gender" :items="genders" placeholder="Gender" />
        </UiField>
      </div>
      <UiField label="CR, %">
        <UiInput v-model="cr" type="number" placeholder="20" />
      </UiField>
      <UiField label="Base price, USD">
        <UiInput v-model="basePrice" type="number" placeholder="40" />
      </UiField>
    </FormDialog>

    <CollapsibleFilterPanel
      class="presets-filter-panel"
      aria-label="Preset filters"
      :active-count="activeFilterCount"
    >
      <template #mobile-actions>
        <UiButton variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
      </template>
      <div class="presets-filters__row">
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
        <UiLabeledField label="Payment model">
          <UiSelect
            v-model="filterPaymentModel"
            :items="paymentModels"
            placeholder="All models"
            empty-label="All models"
            clearable
          />
        </UiLabeledField>
        <div class="presets-filter-panel__reset">
          <UiButton class="filter-panel-reset" variant="ghost" icon="mdi-refresh" @click="resetFilters">Reset</UiButton>
        </div>
      </div>
    </CollapsibleFilterPanel>

    <UiTableCard title="Presets">
      <template #actions>
        <TableCardToolbar
          :refresh-loading="market.loading"
          :export-disabled="filtered.length === 0"
          @refresh="market.loadPresets()"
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
        :cell-copy-value="presetTableCellCopy"
      >
        <template #item.country="{ item }">
          <CountryPick :code="item.country" />
        </template>
        <template #item.trafficSource="{ item }">
          <span class="presets-entity">
            <v-icon :icon="trafficIcon(item.trafficSource)" :color="trafficColor(item.trafficSource)" size="16" />
            {{ trafficLabel(item.trafficSource) }}
          </span>
        </template>
        <template #item.age="{ item }">
          {{ item.age ? item.age : 'Any age' }}
        </template>
        <template #item.gender="{ item }">
          {{ genderLabel(item.gender) }}
        </template>
        <template #item.vertical="{ item }">
          <span class="presets-entity">
            <v-icon :icon="verticalIcon(item.vertical)" :color="verticalColor(item.vertical)" size="16" />
            {{ verticalLabel(item.vertical) }}
          </span>
        </template>
        <template #item.paymentModel="{ item }">
          <ModelTag :model="item.paymentModel" />
        </template>
        <template #item.basePriceCents="{ item }">
          {{ dollars(item.basePriceCents / 100) }}
        </template>
        <template v-if="isAdmin" #item.actions="{ item }">
          <div class="preset-row-actions">
            <v-menu location="bottom end" content-class="preset-row-menu">
              <template #activator="{ props: menuProps }">
                <button
                  type="button"
                  class="preset-row-actions__btn"
                  v-bind="menuProps"
                  :aria-label="`More actions for preset ${item.country}`"
                  title="More"
                >
                  <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="5" cy="12" r="1" />
                    <circle cx="12" cy="12" r="1" />
                    <circle cx="19" cy="12" r="1" />
                  </svg>
                </button>
              </template>
              <div class="preset-row-menu__list">
                <button type="button" class="preset-row-menu__danger" @click="confirmDelete(item)">
                  <v-icon icon="mdi-delete" size="16" />
                  Delete
                </button>
              </div>
            </v-menu>
          </div>
        </template>
        <template #no-data>
          <TableFilterEmpty
            noun="presets"
            unit="preset"
            :filtered="activeFilterCount > 0"
            empty-icon="mdi-tune-variant"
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
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { useTableListLayout } from '@/composables/useTableListLayout'
import CountryFlag from '@/components/CountryFlag.vue'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import ModelTag from '@/components/ModelTag.vue'
import FormDialog from '@/components/FormDialog.vue'
import CollapsibleFilterPanel from '@/components/ui/CollapsibleFilterPanel.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import TableCardToolbar from '@/components/ui/TableCardToolbar.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { COUNTRY_SELECT_ITEMS, countryName } from '@/countries'
import { countFilledFilters } from '@/filterCount'
import { exportTableCsv, cellToString } from '@/tableCsvExport'
import {
  genders,
  genderLabel,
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
import { dollars } from '@/money'
import { useMarketStore, type PresetRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { prepareTableHeaders } from '@/tableHeaders'
import { tableCellCopyFromExport } from '@/tableCellCopy'

const session = useSessionStore()
const market = useMarketStore()
const { tableListLayoutClass } = useTableListLayout()

const presetsLoadError = computed(() => market.error)
useLoadErrorToast(presetsLoadError, () => { void market.loadPresets() })
const isAdmin = computed(() => session.payload?.user?.role === 'admin')
const open = ref(false)
const busy = ref(false)
const formError = ref('')
const countries = COUNTRY_SELECT_ITEMS
const country = ref<string | null>(null)
const trafficSource = ref<string | null>(null)
const age = ref('')
const gender = ref<string | null>('all')
const vertical = ref<string | null>('gambling')
const paymentModel = ref<string | null>('cpl')
const cr = ref('20')
const basePrice = ref('40')

const filterVerticals = ref<string[]>([])
const filterCountries = ref<string[]>([])
const filterTraffics = ref<string[]>([])
const filterPaymentModel = ref<string | null>(null)
const page = ref(1)
const itemsPerPage = ref(100)

const activeFilterCount = computed(() => countFilledFilters({
  verticals: filterVerticals.value,
  countries: filterCountries.value,
  traffics: filterTraffics.value,
  paymentModel: filterPaymentModel.value,
}))

const filtered = computed(() => market.presets.filter((row) => {
  if (filterVerticals.value.length > 0 && !filterVerticals.value.includes(row.vertical)) {
    return false
  }
  if (filterCountries.value.length > 0 && !filterCountries.value.includes(row.country)) {
    return false
  }
  if (filterTraffics.value.length > 0 && !filterTraffics.value.includes(row.trafficSource)) {
    return false
  }
  if (filterPaymentModel.value && row.paymentModel !== filterPaymentModel.value) {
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
  [filterVerticals, filterCountries, filterTraffics, filterPaymentModel],
  () => {
    page.value = 1
  },
)

const headers = computed(() => {
  const base: { title: string; key: string; sortable?: boolean; align?: 'end'; width?: number }[] = [
    { title: 'Country', key: 'country' },
    { title: 'Traffic', key: 'trafficSource' },
    { title: 'Age', key: 'age' },
    { title: 'Gender', key: 'gender' },
    { title: 'Vertical', key: 'vertical' },
    { title: 'Model', key: 'paymentModel' },
    { title: 'CR', key: 'cr' },
    { title: 'Price', key: 'basePriceCents' },
  ]
  if (isAdmin.value) {
    base.push({ title: '', key: 'actions', sortable: false, align: 'end' as const })
  }
  return prepareTableHeaders(base, {
    country: 108,
    trafficSource: 132,
    age: 72,
    gender: 88,
    vertical: 108,
    paymentModel: 100,
    cr: 72,
    basePriceCents: 88,
    actions: 72,
  })
})

function resetFilters(): void {
  filterVerticals.value = []
  filterCountries.value = []
  filterTraffics.value = []
  filterPaymentModel.value = null
  page.value = 1
}

function exportCsv(): void {
  exportTableCsv('presets-catalog.csv', headers.value, filtered.value, adminPresetExportCell)
}

function adminPresetExportCell(key: string, item: PresetRow): string {
  switch (key) {
    case 'country':
      return countryName(item.country)
    case 'trafficSource':
      return trafficLabel(item.trafficSource)
    case 'age':
      return item.age ? item.age : 'Any age'
    case 'gender':
      return genderLabel(item.gender)
    case 'vertical':
      return verticalLabel(item.vertical)
    case 'paymentModel':
      return modelLabel(item.paymentModel)
    case 'cr':
      return `${item.cr}%`
    case 'basePriceCents':
      return dollars(item.basePriceCents / 100)
    default:
      return cellToString((item as Record<string, unknown>)[key])
  }
}

const presetTableCellCopy = tableCellCopyFromExport<PresetRow>(adminPresetExportCell)

function show(): void {
  formError.value = ''
  country.value = null
  trafficSource.value = null
  age.value = ''
  gender.value = 'all'
  vertical.value = 'gambling'
  paymentModel.value = 'cpl'
  cr.value = '20'
  basePrice.value = '40'
  open.value = true
}

async function confirmDelete(item: PresetRow): Promise<void> {
  const label = [item.country, trafficLabel(item.trafficSource), item.age || 'any age'].join(' · ')
  if (!confirm(`Delete preset ${label}?`)) {
    return
  }
  try {
    await market.deletePreset(item.id)
  } catch (error) {
    market.error = error instanceof Error ? error.message : 'Preset was not deleted'
  }
}

async function create(): Promise<void> {
  if (!country.value || !trafficSource.value || !gender.value || !vertical.value || !paymentModel.value) {
    formError.value = 'Fill country, vertical, traffic source, model and gender'
    return
  }
  busy.value = true
  formError.value = ''
  try {
    await market.createPreset({
      country: country.value,
      traffic_source: trafficSource.value,
      age: age.value.trim(),
      gender: gender.value,
      vertical: vertical.value,
      payment_model: paymentModel.value,
      cr: Number(cr.value),
      price: Number(basePrice.value),
    })
    open.value = false
  } catch (error) {
    formError.value = error instanceof Error ? error.message : 'Preset was not created'
  } finally {
    busy.value = false
  }
}

onMounted(() => {
  void market.loadPresets()
})
</script>

<style scoped>
.presets-filter-panel {
  margin-bottom: 16px;
}

.presets-filters__row {
  align-items: end;
  display: grid;
  gap: 14px 12px;
  grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
}

.presets-filter-panel__reset {
  align-self: end;
  display: flex;
  justify-content: flex-end;
  padding-bottom: 1px;
}

.presets-filter-panel__reset :deep(.ui-btn--ghost) {
  font-size: 14px;
  height: auto !important;
  min-height: var(--lm-control-height) !important;
  padding: 0 12px !important;
}

.presets-entity {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.country-pick {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.country-pick > span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.preset-row-actions {
  align-items: center;
  color: var(--lm-primary-deep);
  display: flex;
  gap: 6px;
  justify-content: flex-end;
}

.preset-row-actions__btn {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 5px;
  color: inherit;
  cursor: pointer;
  display: flex;
  padding: 3px;
}

.preset-row-actions__btn:hover,
.preset-row-actions__btn[aria-expanded='true'] {
  background: var(--lm-lavender);
}

.preset-row-menu__list {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: 0 8px 24px #27206414;
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 140px;
  padding: 6px;
}

.preset-row-menu__list > button {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  gap: 9px;
  line-height: 20px;
  min-height: 36px;
  padding: 7px 9px;
  text-align: left;
  width: 100%;
}

.preset-row-menu__list > button:hover,
.preset-row-menu__list > button:focus-visible {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
  font-weight: 600;
  outline: none;
}

.preset-row-menu__list > button.preset-row-menu__danger:hover,
.preset-row-menu__list > button.preset-row-menu__danger:focus-visible {
  background: #fde8ec;
  color: #c42f50;
}

@media (max-width: 1100px) {
  .presets-filters__row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .presets-filter-panel__reset {
    grid-column: 1 / -1;
    justify-content: flex-start;
  }
}

@media (max-width: 640px) {
  .presets-filters__row {
    grid-template-columns: 1fr;
  }
}
</style>

<style>
.preset-row-menu.v-overlay__content {
  background: transparent;
  box-shadow: none;
}
</style>
