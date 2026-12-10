<template>
  <div class="dlv-table">
    <template v-if="mobile">
      <UiRowList :items="pagedPhoneRows" item-key="id" clickable @pick="emit('open', $event.delivery)">
        <template #row="{ item }">
          <span class="dlv-phone__icon" :data-tone="STATUS_VIEW[item.status].tone">
            <v-icon :icon="STATUS_VIEW[item.status].icon" size="18" />
          </span>
          <span class="dlv-phone__main">
            <strong>{{ leadDisplayId(item.delivery.leadId) }} · {{ partnerName(item.delivery.partnerId) }}</strong>
            <small>{{ stamp(item.at) }} · {{ item.country }}</small>
          </span>
          <span class="dlv-phone__side">
            <b :data-tone="STATUS_VIEW[item.status].tone">{{ STATUS_VIEW[item.status].label }}</b>
            <small>{{ item.delivery.response.status }} · {{ durationText(item.durationMs) }}</small>
          </span>
        </template>
        <template #empty>
          <slot name="empty" />
        </template>
      </UiRowList>
      <UiTablePagination
        v-if="rows.length > itemsPerPage"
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
      v-model="selectedModel"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      v-model:sort-by="sortBy"
      class="dlv-table__grid"
      :headers="headers"
      :items="tableRows"
      :items-per-page-options="[100, 200, 500]"
      :custom-key-sort="keySort"
      :item-selectable="selectable"
      :cell-copy="false"
      item-value="id"
      show-select
      hover
      @click:row="onRow"
    >
      <template #item.at="{ item }">
        <span class="dlv-time" :title="stamp(item.at)">{{ stamp(item.at) }}</span>
      </template>
      <template #item.lead="{ item }">
        <span class="dlv-lead">{{ leadDisplayId(item.delivery.leadId) }}</span>
      </template>
      <template #item.partner="{ item }">
        <span class="dlv-account" @click.stop>
          <AccountLink :id="item.delivery.partnerId" />
          <small>{{ item.delivery.adapter }}</small>
        </span>
      </template>
      <template #item.buyer="{ item }">
        <span class="dlv-account" @click.stop>
          <AccountLink :id="item.delivery.buyerId" />
        </span>
      </template>
      <template #item.country="{ item }">
        <CountryPick :code="item.country" />
      </template>
      <template #item.status="{ item }">
        <span class="dlv-result">
          <StatusChip :status="item.status" :tone="viewOf(item.status).tone" :label="viewOf(item.status).label" />
          <code :data-tone="viewOf(item.status).tone">{{ item.delivery.response.status }}</code>
          <span v-if="item.tries > 1" class="dlv-result__tries" :title="`${item.tries} tries`">×{{ item.tries }}</span>
        </span>
      </template>
      <template #item.durationMs="{ item }">
        <span class="dlv-duration" :class="{ 'dlv-duration--slow': item.durationMs >= SLOW_MS }">{{ durationText(item.durationMs) }}</span>
      </template>
      <template #item.actions="{ item }">
        <div class="ui-table-cell-actions dlv-actions" @click.stop>
          <v-btn
            v-if="isResendable(item.delivery)"
            icon="mdi-send-outline"
            variant="text"
            size="small"
            :aria-label="`Resend ${leadDisplayId(item.delivery.leadId)}`"
            title="Resend now"
            @click="emit('resend', item.delivery)"
          />
          <v-btn
            icon="mdi-text-box-search-outline"
            variant="text"
            size="small"
            :aria-label="`Details of ${leadDisplayId(item.delivery.leadId)}`"
            title="What was sent and what came back"
            @click="emit('open', item.delivery)"
          />
        </div>
      </template>
      <template #no-data>
        <slot name="empty" />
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
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DeliveryStatus, DemoDelivery } from '@/adminDemo'
import AccountLink from '@/components/admin/AccountLink.vue'
import CountryPick from '@/components/CountryPick.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { stamp } from '@/dates'
import { leadDisplayId } from '@/orderDisplay'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { prepareTableHeaders } from '@/tableHeaders'
import { useCompactTableActions, useViewport } from '@/viewport'
import { durationText, isResendable, STATUS_VIEW, type StatusView } from './deliveryView'

interface DeliveryRow {
  id: string
  delivery: DemoDelivery
  at: number
  status: DeliveryStatus
  country: string
  durationMs: number
  tries: number
}

const SLOW_MS = 3000
const STATUS_RANK: Record<DeliveryStatus, number> = { failed: 0, retrying: 1, duplicate: 2, delivered: 3 }

const props = defineProps<{
  rows: DemoDelivery[]
}>()

const emit = defineEmits<{
  open: [delivery: DemoDelivery]
  resend: [delivery: DemoDelivery]
}>()

const selected = defineModel<string[]>('selected', { default: () => [] })

const demo = useAdminDemoStore()
const { mobile } = useViewport()
const narrow = useCompactTableActions()

const page = ref(1)
const itemsPerPage = ref(100)
const sortBy = ref<{ key: string, order: 'asc' | 'desc' }[]>([{ key: 'at', order: 'desc' }])

const tableRows = computed((): DeliveryRow[] => props.rows.map((delivery) => ({
  id: delivery.id,
  delivery,
  at: delivery.at,
  status: delivery.status,
  country: delivery.country,
  durationMs: delivery.durationMs,
  tries: delivery.attempts.length,
})))

const pageCount = computed(() => Math.max(1, Math.ceil(props.rows.length / itemsPerPage.value)))
const pagedPhoneRows = computed(() => tableRows.value.slice((page.value - 1) * itemsPerPage.value, page.value * itemsPerPage.value))

const selectedModel = computed({
  get: () => selected.value,
  set: (value: unknown[]) => {
    selected.value = value.filter((item): item is string => typeof item === 'string')
  },
})

const headers = computed(() => prepareTableHeaders([
  { title: 'Time', key: 'at' },
  { title: 'Lead', key: 'lead', sortable: false },
  { title: 'Partner', key: 'partner', sortable: false },
  { title: 'Affiliate', key: 'buyer', sortable: false },
  { title: 'Country', key: 'country' },
  { title: 'Result', key: 'status' },
  { title: 'Response', key: 'durationMs', align: 'end' as const },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
].filter((header) => !narrow.value || !['country', 'durationMs'].includes(header.key)), { at: 104, lead: 80, partner: 150, buyer: 140, country: 64, status: 150, durationMs: 80, actions: 80 }))

const keySort = {
  status: (left: DeliveryStatus, right: DeliveryStatus) => STATUS_RANK[left] - STATUS_RANK[right],
}

watch(() => props.rows.length, () => {
  if (page.value > pageCount.value) page.value = pageCount.value
})

function viewOf(status: DeliveryStatus): StatusView {
  return STATUS_VIEW[status]
}

function selectable(row: DeliveryRow): boolean {
  return isResendable(row.delivery)
}

function partnerName(id: string): string {
  return demo.account(id)?.name ?? '—'
}

function onRow(_event: Event, row: { item: DeliveryRow }): void {
  emit('open', row.item.delivery)
}
</script>

<style scoped>
.dlv-table {
  min-width: 0;
}

.dlv-table :deep(.ui-data-table tbody tr) {
  cursor: pointer;
}

.dlv-table :deep(.ui-data-table tbody td) {
  height: 48px !important;
}

.dlv-table :deep(.v-selection-control) {
  --v-selection-control-size: 32px;
}

.dlv-time {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.dlv-lead {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.dlv-account {
  display: inline-flex;
  flex-direction: column;
  gap: 1px;
  max-width: 100%;
  min-width: 0;
  vertical-align: middle;
}

.dlv-account small {
  color: var(--lm-muted);
  font-size: 11.5px;
  padding-left: 16px;
}

.dlv-result {
  align-items: center;
  display: inline-flex;
  gap: 8px;
}

.dlv-result code {
  background: none;
  color: var(--lm-muted);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  font-weight: 700;
  padding: 0;
}

.dlv-result code[data-tone='error'] {
  color: #b82732;
}

.dlv-result__tries {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.dlv-duration {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.dlv-duration--slow {
  color: var(--yellow-strong);
  font-weight: 700;
}

.dlv-actions {
  gap: 0;
}

.dlv-phone__icon {
  align-items: center;
  background: var(--success-soft);
  border-radius: 10px;
  color: var(--success-strong);
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.dlv-phone__icon[data-tone='error'] {
  background: #ffe7eb;
  color: #b82732;
}

.dlv-phone__icon[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.dlv-phone__icon[data-tone='default'] {
  background: #eeedf8;
  color: #65648a;
}

.dlv-phone__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.dlv-phone__main strong {
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dlv-phone__side {
  align-items: flex-end;
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  gap: 2px;
}

.dlv-phone__side b {
  color: var(--success-strong);
  font-size: 13px;
}

.dlv-phone__side b[data-tone='error'] {
  color: #b82732;
}

.dlv-phone__side b[data-tone='warning'] {
  color: var(--yellow-strong);
}

.dlv-phone__side b[data-tone='default'] {
  color: #65648a;
}

.dlv-phone__side small {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.dlv-phone__main small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
