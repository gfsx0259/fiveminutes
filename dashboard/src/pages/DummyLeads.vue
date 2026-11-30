<template>
  <div class="dummy-page">
    <div class="page-head">
      <div>
        <h1>Dummy leads</h1>
        <p>{{ summaryLine }}</p>
      </div>
      <div class="dummy-head-end">
        <aside v-if="countries.length > 0" class="dummy-countries" aria-label="Leads by country">
          <header>
            <span>By country</span>
            <b>{{ filtered.length }}</b>
          </header>
          <div v-for="row in countries.slice(0, 5)" :key="row.country" class="dummy-countries__row">
            <span class="dummy-countries__name">
              <CountryPick v-if="row.country" :code="row.country" :show-label="false" />
              {{ row.country || 'Unknown' }}
            </span>
            <span class="dummy-countries__bar"><i :style="{ width: `${(row.count / countries[0].count) * 100}%` }" /></span>
            <b>{{ row.count }}</b>
          </div>
          <small v-if="countries.length > 5">+{{ countries.length - 5 }} more</small>
        </aside>
      </div>
    </div>

    <v-alert v-if="store.error" type="error" variant="tonal" class="mb-4" closable @click:close="store.error = ''">
      {{ store.error }}
    </v-alert>

    <section class="dummy-filters" aria-label="Lead filters">
      <div class="dummy-filters__row">
        <UiLabeledField label="Search">
          <UiInput v-model="search" placeholder="Name, email, phone, id" aria-label="Search" />
        </UiLabeledField>
        <UiLabeledField label="Adapter">
          <UiSelect v-model="adapters" :items="adapterItems" multiple clearable placeholder="All adapters" empty-label="All adapters" />
        </UiLabeledField>
        <UiLabeledField label="Country">
          <CountryMultiSelect v-model="countryFilter" />
        </UiLabeledField>
        <UiLabeledField label="Deposit">
          <UiSelect v-model="deposit" :items="depositItems" clearable placeholder="Any" empty-label="Any" />
        </UiLabeledField>
        <UiButton class="filter-panel-reset" variant="ghost" icon="mdi-refresh" :disabled="activeFilters === 0" @click="resetFilters">Reset</UiButton>
      </div>
    </section>

    <UiTableCard title="Leads">
      <template #actions>
        <UiButton variant="outline" icon="mdi-refresh" :loading="store.loadingLeads" @click="refresh">Refresh</UiButton>
      </template>
      <UiDataTable
        :headers="headers"
        :items="filtered"
        :loading="store.loadingLeads"
        :no-data-text="store.loadingLeads ? 'Loading...' : 'No leads'"
        item-value="id"
        hover
        show-expand
        fixed-header
        :items-per-page="10"
        :items-per-page-options="[10, 25, 50, 100]"
        :cell-copy="false"
      >
        <template #item.id="{ item }">
          <CopyableText :text="String(item.id ?? '—')" />
        </template>

        <template #item.lead_name="{ item }">
          <span v-if="item.lead_name">{{ item.lead_name }}</span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.lead_country="{ item }">
          <CountryPick v-if="item.lead_country" :code="item.lead_country" />
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.lead_phone="{ item }">
          <CopyableText v-if="item.lead_phone" :text="item.lead_phone" />
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.lead_email="{ item }">
          <CopyableText v-if="item.lead_email" :text="item.lead_email" truncate max-width="220px" />
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.adapter_slug="{ item }">
          <StatusChip v-if="item.adapter_slug" :status="item.adapter_slug" tone="default" />
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.status="{ item }">
          <div v-if="editable(item)" @click.stop>
            <UiSelect
              :model-value="item.status"
              :items="statusOptions(item)"
              compact
              :loading="updatingId === item.id"
              :disabled="updatingId === item.id"
              class="dummy-status"
              aria-label="Lead status"
              @update:model-value="(status: string) => changeStatus(item, status)"
            />
          </div>
          <span v-else class="dummy-rejected">Rejected</span>
        </template>

        <template #item.deposited="{ item }">
          <div v-if="editable(item)" @click.stop>
            <UiSwitch
              :model-value="Boolean(item.deposited)"
              :disabled="updatingId === item.id"
              aria-label="Deposited"
              @update:model-value="(value: boolean) => changeDeposit(item, value)"
            />
          </div>
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #item.created_at="{ item }">{{ item.created_at.slice(0, 19).replace('T', ' ') }}</template>

        <template #item.request_path="{ item }">
          <CopyableText v-if="item.request_path" :text="item.request_path" truncate max-width="240px" />
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template #expanded-row="{ columns, item }">
          <tr>
            <td :colspan="columns.length" class="dummy-details">
              <template v-if="item.rejection">
                <h4>Rejection</h4>
                <pre>{{ pretty(item.rejection) }}</pre>
              </template>
              <h4>External ID</h4>
              <pre>{{ item.external_id }}</pre>
              <h4>Headers</h4>
              <pre>{{ pretty(item.headers) }}</pre>
              <h4>Body</h4>
              <pre>{{ pretty(bodyOf(item)) }}</pre>
            </td>
          </tr>
        </template>
      </UiDataTable>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import CopyableText from '@/components/CopyableText.vue'
import CountryMultiSelect from '@/components/CountryMultiSelect.vue'
import CountryPick from '@/components/CountryPick.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiSwitch from '@/components/ui/UiSwitch.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { useTrackingDummyStore } from '@/stores/trackingDummy'
import { prepareTableHeaders } from '@/tableHeaders'
import { defaultStatusValues, leadCountry, leadEmail, leadName, leadPhone, type DummyLead } from '@/trackingDummy'

/** Everything else on a lead is the body the partner sent. */
const META_KEYS = new Set(['id', 'external_id', 'adapter_slug', 'status', 'deposited', 'created_at', 'headers', 'request_path', 'rejection'])

/** A lead with the fields the table shows, read from the body whatever the CRM calls them. */
interface Row extends DummyLead {
  lead_name: string
  lead_country: string
  lead_phone: string
  lead_email: string
}

const DERIVED_KEYS = ['lead_name', 'lead_country', 'lead_phone', 'lead_email']

const store = useTrackingDummyStore()
const updatingId = ref<number | null>(null)

const search = ref('')
const adapters = ref<string[]>([])
const countryFilter = ref<string[]>([])
const deposit = ref<string | null>(null)

const depositItems = [{ title: 'Deposited', value: 'yes' }, { title: 'Not deposited', value: 'no' }]

const headers = prepareTableHeaders(
  [
    { title: 'ID', key: 'id' },
    { title: 'Name', key: 'lead_name' },
    { title: 'Country', key: 'lead_country' },
    { title: 'Phone', key: 'lead_phone' },
    { title: 'Email', key: 'lead_email' },
    { title: 'Adapter', key: 'adapter_slug' },
    { title: 'Status', key: 'status' },
    { title: 'FTD', key: 'deposited' },
    { title: 'Created', key: 'created_at' },
    { title: 'Path', key: 'request_path' },
  ],
  { id: 70, lead_name: 170, lead_country: 100, lead_phone: 150, lead_email: 220, adapter_slug: 110, status: 140, deposited: 80, created_at: 160, request_path: 240 },
)

const rows = computed((): Row[] => store.leads.map((lead) => ({
  ...lead,
  lead_name: leadName(lead),
  lead_country: leadCountry(lead),
  lead_phone: leadPhone(lead),
  lead_email: leadEmail(lead),
})))

const adapterItems = computed(() => [...new Set(rows.value.map((row) => row.adapter_slug).filter(Boolean))].sort().map((slug) => ({ title: String(slug), value: String(slug) })))

const filtered = computed((): Row[] => {
  const needle = search.value.trim().toLowerCase()

  return rows.value.filter((row) => {
    if (adapters.value.length > 0 && !adapters.value.includes(row.adapter_slug ?? '')) return false
    if (countryFilter.value.length > 0 && !countryFilter.value.includes(row.lead_country)) return false
    if (deposit.value === 'yes' && !row.deposited) return false
    if (deposit.value === 'no' && row.deposited) return false

    return needle === '' || [row.lead_name, row.lead_email, row.lead_phone, String(row.id ?? ''), row.external_id].some((value) => value.toLowerCase().includes(needle))
  })
})

const countries = computed(() => {
  const counts = new Map<string, number>()
  for (const row of filtered.value) counts.set(row.lead_country, (counts.get(row.lead_country) ?? 0) + 1)

  return [...counts.entries()].map(([country, count]) => ({ country, count })).sort((left, right) => right.count - left.count)
})

const activeFilters = computed(() =>
  [search.value.trim() !== '', adapters.value.length > 0, countryFilter.value.length > 0, deposit.value !== null].filter(Boolean).length,
)

const summaryLine = computed(() => {
  const accepted = rows.value.filter((row) => !row.rejection).length

  return `Leads the tracking dummy took · ${filtered.value.length} of ${rows.value.length} · ${accepted} accepted, ${rows.value.length - accepted} rejected`
})

function resetFilters(): void {
  search.value = ''
  adapters.value = []
  countryFilter.value = []
  deposit.value = null
}

const statusesBySlug = computed(() => new Map(
  store.contracts.map((contract) => [contract.slug, contract.status_values?.length ? contract.status_values : defaultStatusValues]),
))

function statusesOf(lead: DummyLead): string[] {
  const options = [...(lead.adapter_slug ? statusesBySlug.value.get(lead.adapter_slug) : undefined) ?? defaultStatusValues]
  if (lead.status && !options.includes(lead.status)) options.unshift(lead.status)

  return options
}

const statusOptions = (lead: DummyLead): { title: string, value: string }[] =>
  statusesOf(lead).map((status) => ({ title: status, value: status }))

const editable = (lead: DummyLead): boolean => typeof lead.id === 'number' && !lead.rejection

async function changeStatus(lead: DummyLead, status: string): Promise<void> {
  if (!editable(lead) || lead.status === status) return
  updatingId.value = lead.id as number
  await store.setStatus(lead.id as number, status)
  updatingId.value = null
}

async function changeDeposit(lead: DummyLead, deposited: boolean): Promise<void> {
  if (!editable(lead) || Boolean(lead.deposited) === deposited) return
  updatingId.value = lead.id as number
  await store.setDeposited(lead.id as number, deposited)
  updatingId.value = null
}

function bodyOf(lead: DummyLead): Record<string, unknown> {
  return Object.fromEntries(Object.entries(lead).filter(([key]) => !META_KEYS.has(key) && !DERIVED_KEYS.includes(key)))
}

const pretty = (value: unknown): string => JSON.stringify(value ?? {}, null, 2)

function refresh(): void {
  void store.loadContracts()
  void store.loadLeads()
}

onMounted(refresh)
</script>

<style scoped>
.dummy-head-end {
  align-items: flex-start;
  display: flex;
  gap: 12px;
}

.dummy-countries {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: var(--lm-shadow);
  display: grid;
  font-size: 12px;
  gap: 4px;
  min-width: 220px;
  padding: 8px 12px;
}

.dummy-countries header {
  color: var(--lm-muted);
  display: flex;
  font-weight: 600;
  justify-content: space-between;
}

.dummy-countries header b {
  color: var(--lm-primary);
}

.dummy-countries__row {
  align-items: center;
  display: grid;
  gap: 8px;
  grid-template-columns: 62px minmax(0, 1fr) 24px;
}

.dummy-countries__name {
  align-items: center;
  display: inline-flex;
  font-weight: 600;
  gap: 5px;
}

.dummy-countries__bar {
  background: var(--lm-lavender);
  border-radius: 999px;
  height: 5px;
  overflow: hidden;
}

.dummy-countries__bar i {
  background: linear-gradient(90deg, #8d7bf5, #5b45e8);
  border-radius: 999px;
  display: block;
  height: 100%;
}

.dummy-countries__row b {
  text-align: right;
}

.dummy-countries small {
  color: var(--lm-muted);
}

.dummy-filters {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  margin-bottom: 14px;
  padding: 12px 16px;
}

.dummy-filters__row {
  align-items: flex-end;
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(180px, 1.4fr) repeat(3, minmax(0, 1fr)) auto;
}

.dummy-status {
  width: 112px;
}

.dummy-rejected {
  color: #c0392b;
  font-weight: 600;
}

.dummy-details {
  padding: 14px 18px;
}

.dummy-details h4 {
  color: #101024;
  font-size: 13px;
  margin: 10px 0 6px;
}

.dummy-details h4:first-child {
  margin-top: 0;
}

.dummy-details pre {
  background: #f6f5ff;
  border-radius: 8px;
  font-size: 12px;
  margin: 0;
  padding: 10px 12px;
  white-space: pre-wrap;
  word-break: break-word;
}

@media (max-width: 1100px) {
  .dummy-head-end {
    flex-direction: column;
  }

  .dummy-filters__row {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
