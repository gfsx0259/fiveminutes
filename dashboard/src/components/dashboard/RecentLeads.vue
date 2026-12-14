<template>
  <div class="recent-leads">
    <UiRowList v-if="mobile" :items="loading ? [] : rows" item-key="uuid" :loading="loading">
      <template #row="{ item }">
        <CountryPick :code="item.country" class="recent-leads__flag" />
        <span class="recent-leads__phone-main">
          <strong>{{ item.name }} <span class="recent-leads__muted">{{ leadDisplayId(item.uuid) }}</span></strong>
          <small>{{ momentOf(item.at, now) }} · {{ dollars(item.cost) }}{{ item.model ? ` · ${item.model.toUpperCase()}` : '' }}</small>
        </span>
        <StatusChip :status="item.status" :label="item.label" :tone="item.tone" />
      </template>
      <template #empty>
        <UiEmpty icon="mdi-account-multiple-outline" title="No leads yet" compact plain />
      </template>
    </UiRowList>
    <UiDataTable
      v-else
      :headers="headers"
      :cell-copy-value="recentLeadCellCopy"
      :items="loading ? [] : rows"
      :loading="loading"
      :items-per-page="-1"
      hide-default-footer
      item-value="uuid"
      hover
    >
      <template #item.at="{ item }">
        <span class="recent-leads__muted">{{ momentOf(item.at, now) }}</span>
      </template>
      <template #item.name="{ item }">
        <b>{{ item.name }}</b> <span class="recent-leads__muted">{{ leadDisplayId(item.uuid) }}</span>
      </template>
      <template #item.country="{ item }">
        <CountryPick :code="item.country" />
      </template>
      <template #item.trafficSource="{ item }">
        <TrafficSourceLabel :source="item.trafficSource" />
      </template>
      <template #item.model="{ item }">
        <ModelTag :model="item.model" />
      </template>
      <template #item.cost="{ item }">
        <span v-if="item.cost" :class="{ 'recent-leads__muted': !item.paid }">{{ dollars(item.cost) }}</span>
        <span v-else class="recent-leads__muted">—</span>
      </template>
      <template #item.status="{ item }">
        <StatusChip :status="item.status" :label="item.label" :tone="item.tone" />
      </template>
      <template #no-data>
        <UiEmpty
          icon="mdi-account-multiple-outline"
          title="No leads yet"
          :text="leads ? 'Leads you send show up here with what the partner decided and what you were paid.' : 'Leads you buy from stock or receive by orders show up here with the status you set.'"
          compact
          plain
        />
      </template>
    </UiDataTable>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CountryPick from '@/components/CountryPick.vue'
import ModelTag from '@/components/ModelTag.vue'
import StatusChip from '@/components/StatusChip.vue'
import TrafficSourceLabel from '@/components/TrafficSourceLabel.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import { useViewport } from '@/viewport'
import { dollars } from '@/money'
import { leadDisplayId } from '@/orderDisplay'
import { momentOf, outcomeView, type Purchase } from '@/purchases'
import type { CabinetLead } from '@/stores/leads'
import { buyerNetCents, paidToBuyer, supplyOutcome, type SupplyOutcome } from '@/supply'
import { prepareTableHeaders } from '@/tableHeaders'
import { copyTextFromExportCell } from '@/tableCellCopy'

const props = withDefaults(defineProps<{
  purchases?: Purchase[]
  leads?: CabinetLead[] | null
  models?: Map<string, string>
  markup?: number
  now: number
  loading?: boolean
}>(), {
  purchases: () => [],
  leads: null,
  models: () => new Map(),
  markup: 10,
  loading: false,
})

const UNSOLD_STATUS: Record<string, { label: string, tone: string }> = {
  new: { label: 'New', tone: 'default' },
  in_stock: { label: 'In stock', tone: 'lavender' },
}

const SUPPLY_OUTCOME: Record<Exclude<SupplyOutcome, 'unsold'>, { chip: string, label: string, tone: string }> = {
  waiting: { chip: 'sold', label: 'Waiting for partner', tone: 'warning' },
  paid: { chip: 'delivered', label: 'Paid', tone: 'success' },
  approved: { chip: 'approved', label: 'Approved, paid', tone: 'success' },
  rejected: { chip: 'rejected', label: 'Rejected', tone: 'error' },
}

function supplyView(lead: CabinetLead): { chip: string, label: string, tone: string } {
  const outcome = supplyOutcome(lead)
  if (outcome !== 'unsold') return SUPPLY_OUTCOME[outcome]
  const status = lead.status ?? ''
  return { chip: status, ...(UNSOLD_STATUS[status] ?? { label: status || '—', tone: 'default' }) }
}

const headers = computed(() => prepareTableHeaders(
  [
    { title: 'Time', key: 'at', sortable: false },
    { title: 'Lead', key: 'name', sortable: false },
    { title: 'Country', key: 'country', sortable: false },
    { title: 'Traffic', key: 'trafficSource', sortable: false },
    { title: 'Model', key: 'model', sortable: false },
    { title: props.leads ? 'Payout' : 'Price', key: 'cost', sortable: false, align: 'end' as const },
    { title: 'Status', key: 'status', sortable: false },
  ],
  {
    at: 120,
    name: 160,
    country: 80,
    trafficSource: 120,
    model: 72,
    cost: 84,
    status: 160,
  },
))

const { mobile } = useViewport()

type RecentLeadRow = {
  uuid: string
  at: number
  name: string
  country: string
  trafficSource: string
  model: string
  cost: number
  paid: boolean
  status: string
  label: string
  tone: string
}

function recentLeadCellCopy(key: string, item: Record<string, unknown>): string | null {
  const row = item as RecentLeadRow
  switch (key) {
    case 'at':
      return copyTextFromExportCell(momentOf(row.at, props.now))
    case 'name':
      return row.name
    case 'country':
      return row.country
    case 'trafficSource':
      return row.trafficSource
    case 'model':
      return row.model
    case 'cost':
      return copyTextFromExportCell(dollars(row.cost))
    default:
      return null
  }
}

function shortName(lead: CabinetLead): string {
  return `${lead.firstName} ${lead.lastName.charAt(0)}.`.trim()
}

const rows = computed((): RecentLeadRow[] => {
  if (props.leads) {
    return [...props.leads]
      .sort((left, right) => Date.parse(right.createdAt) - Date.parse(left.createdAt))
      .slice(0, 7)
      .map((lead) => {
        const view = supplyView(lead)
        return {
          uuid: lead.uuid,
          at: Date.parse(lead.createdAt),
          name: shortName(lead),
          country: lead.country,
          trafficSource: lead.trafficSource,
          model: props.models.get(lead.presetId ?? '') ?? '',
          cost: buyerNetCents(lead, props.markup) / 100,
          paid: paidToBuyer(lead),
          status: view.chip,
          label: view.label,
          tone: view.tone,
        }
      })
  }
  return props.purchases.slice(-7).reverse().map((purchase) => ({
    uuid: purchase.lead.uuid,
    at: purchase.at,
    name: shortName(purchase.lead),
    country: purchase.lead.country,
    trafficSource: purchase.lead.trafficSource,
    model: purchase.model,
    cost: purchase.cost,
    paid: true,
    status: purchase.outcome,
    label: outcomeView(purchase.outcome).label,
    tone: outcomeView(purchase.outcome).tone,
  }))
})
</script>

<style scoped>
.recent-leads :deep(.ui-data-table-shell),
.recent-leads :deep(.v-table__wrapper) {
  min-height: 0;
}

.recent-leads :deep(.v-table__wrapper > table) {
  min-width: 800px;
}

.recent-leads__flag {
  flex: 0 0 auto;
  width: auto;
}

.recent-leads__phone-main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.recent-leads__phone-main small {
  color: var(--lm-muted);
  font-size: 12px;
}

.recent-leads__muted {
  color: var(--lm-muted);
}

.recent-leads__empty {
  color: var(--lm-muted);
  padding: 32px 0;
}
</style>
