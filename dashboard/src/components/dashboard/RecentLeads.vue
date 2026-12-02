<template>
  <div class="recent-leads">
    <UiRowList v-if="mobile" :items="loading ? [] : rows" item-key="uuid" :loading="loading">
      <template #row="{ item }">
        <CountryPick :code="item.country" class="recent-leads__flag" />
        <span class="recent-leads__phone-main">
          <strong>{{ item.name }} <span class="recent-leads__muted">{{ leadDisplayId(item.uuid) }}</span></strong>
          <small>{{ momentOf(item.at, now) }} · {{ dollars(item.cost) }} · {{ item.model.toUpperCase() }}</small>
        </span>
        <StatusChip :status="item.outcome" :label="outcomeView(item.outcome).label" :tone="outcomeView(item.outcome).tone" />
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
        {{ dollars(item.cost) }}
      </template>
      <template #item.outcome="{ item }">
        <StatusChip :status="item.outcome" :label="outcomeView(item.outcome).label" :tone="outcomeView(item.outcome).tone" />
      </template>
      <template #no-data>
        <UiEmpty
          icon="mdi-account-multiple-outline"
          title="No leads yet"
          text="Leads you buy from stock or receive by orders show up here with the status you set."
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
import { momentOf, outcomeView, type Outcome, type Purchase } from '@/purchases'
import { prepareTableHeaders } from '@/tableHeaders'
import { copyTextFromExportCell } from '@/tableCellCopy'

const props = withDefaults(defineProps<{
  purchases: Purchase[]
  now: number
  loading?: boolean
}>(), {
  loading: false,
})

const headers = prepareTableHeaders(
  [
    { title: 'Time', key: 'at', sortable: false },
    { title: 'Lead', key: 'name', sortable: false },
    { title: 'Country', key: 'country', sortable: false },
    { title: 'Traffic', key: 'trafficSource', sortable: false },
    { title: 'Model', key: 'model', sortable: false },
    { title: 'Price', key: 'cost', sortable: false, align: 'end' as const },
    { title: 'Status', key: 'outcome', sortable: false },
  ],
  {
    at: 120,
    name: 160,
    country: 80,
    trafficSource: 120,
    model: 72,
    cost: 84,
    outcome: 150,
  },
)

const { mobile } = useViewport()

type RecentLeadRow = {
  uuid: string
  at: number
  name: string
  country: string
  trafficSource: string
  model: string
  cost: number
  outcome: Outcome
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

const rows = computed((): RecentLeadRow[] => props.purchases.slice(-7).reverse().map((purchase) => ({
  uuid: purchase.lead.uuid,
  at: purchase.at,
  name: `${purchase.lead.firstName} ${purchase.lead.lastName.charAt(0)}.`.trim(),
  country: purchase.lead.country,
  trafficSource: purchase.lead.trafficSource,
  model: purchase.model,
  cost: purchase.cost,
  outcome: purchase.outcome,
})))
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
