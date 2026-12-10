<template>
  <template v-if="list">
    <UiRowList :items="pagedRows" item-key="id" clickable @pick="pick">
      <template #row="{ item }">
        <span class="ledger-icon" :style="{ '--tone': ledgerTypeView(item.type).color }"><v-icon :icon="ledgerTypeView(item.type).icon" size="15" /></span>
        <span class="ledger-phone__main">
          <strong>{{ item.group && item.group.accounts > 1 ? detailsOf(item).title : item.accountName }}</strong>
          <small>{{ item.group && item.group.accounts > 1 ? detailsOf(item).text : [detailsOf(item).title, detailsOf(item).short].filter(Boolean).join(' · ') }}</small>
          <small>{{ [rowTime(item), byText(item)].filter(Boolean).join(' · ') }}<span v-if="item.fresh" class="ledger-new">New</span></small>
          <LedgerWallet v-if="item.wallet" :row="item" compact />
        </span>
        <span class="ledger-phone__money">
          <b class="ledger-amount" :class="{ 'ledger-amount--in': item.amountCents > 0, 'ledger-amount--quiet': focusFee }">{{ signedDollars(item.amountCents) }}</b>
          <small v-if="focusFee && item.type === feeType" class="ledger-fee ledger-fee--focus">fee {{ centsText(item.feeCents) }}</small>
          <small v-else-if="!item.group">{{ centsText(item.balanceAfterCents) }}</small>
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
      @update:page="page = $event"
      @update:items-per-page="itemsPerPage = $event"
    />
  </template>
  <UiDataTable
    v-else
    v-model:page="page"
    v-model:items-per-page="itemsPerPage"
    v-model:sort-by="sortBy"
    class="ledger-table"
    :class="{ 'ledger-table--narrow': narrow }"
    :headers="headers"
    :items="rows"
    :cell-copy="false"
    :row-props="rowProps"
    item-value="id"
    hover
    @click:row="onRow"
  >
    <template #item.at="{ item }">
      <span class="ledger-when">
        <span class="ledger-time">{{ rowTime(item) }}</span>
        <small v-if="byText(item)" :title="item.by">{{ byText(item) }}</small>
      </span>
    </template>
    <template #item.account="{ item }">
      <span v-if="item.group && item.group.accounts > 1" class="ledger-muted">{{ countText(item.group.accounts, item.role === 'buyer' ? 'affiliate' : 'partner', item.role === 'buyer' ? 'affiliates' : 'partners') }}</span>
      <span v-else class="ledger-account">
        <AccountLink :id="item.accountId" @click.stop />
        <small>{{ roleTitle(item.role) }}</small>
      </span>
    </template>
    <template #item.details="{ item }">
      <span class="ledger-details">
        <span class="ledger-icon" :style="{ '--tone': ledgerTypeView(item.type).color }" :title="ledgerTypeView(item.type).label">
          <v-icon :icon="ledgerTypeView(item.type).icon" size="15" />
        </span>
        <span class="ledger-details__text">
          <strong>{{ detailsOf(item).title }}<span v-if="item.fresh" class="ledger-new">New</span></strong>
          <small v-if="detailsOf(item).text" :title="item.group ? 'Open to see each entry' : detailsOf(item).text">{{ detailsOf(item).text }}</small>
          <LedgerWallet v-if="item.wallet" :row="item" />
        </span>
      </span>
    </template>
    <template #item.amountCents="{ item }">
      <span class="ledger-amount" :class="{ 'ledger-amount--in': item.amountCents > 0, 'ledger-amount--quiet': focusFee }">{{ signedDollars(item.amountCents) }}</span>
    </template>
    <template #item.feeCents="{ item }">
      <span v-if="item.feeCents && item.type === feeType" class="ledger-fee" :class="{ 'ledger-fee--focus': focusFee }">{{ centsText(item.feeCents) }}</span>
      <span v-else class="ledger-muted">—</span>
    </template>
    <template #item.balanceAfterCents="{ item }">
      <span v-if="item.group" class="ledger-muted">—</span>
      <span v-else class="ledger-balance">{{ centsText(item.balanceAfterCents) }}</span>
    </template>
    <template #no-data>
      <slot name="empty" />
    </template>
    <template #bottom>
      <UiTablePagination
        v-if="rows.length > 0"
        :page="page"
        :page-count="pageCount"
        :items-length="rows.length"
        :items-per-page="itemsPerPage"
        @update:page="page = $event"
        @update:items-per-page="itemsPerPage = $event"
      />
    </template>
  </UiDataTable>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { LedgerType } from '@/adminDemo'
import AccountLink from '@/components/admin/AccountLink.vue'
import LedgerWallet from '@/components/admin/ledger/LedgerWallet.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import {
  centsText,
  byText,
  countText,
  detailsOf,
  ledgerTypeView,
  roleTitle,
  rowTime,
  signedDollars,
  type LedgerRow,
} from '@/components/admin/ledger/ledgerModel'
import { prepareTableHeaders } from '@/tableHeaders'

const props = defineProps<{
  rows: LedgerRow[]
  list: boolean
  narrow: boolean
  singleAccount: boolean
  focusFee: boolean
  feeType: LedgerType
  resetKey: string
}>()

const emit = defineEmits<{
  open: [row: LedgerRow]
  drill: [row: LedgerRow]
}>()

const headers = computed(() => prepareTableHeaders([
  { title: 'Time', key: 'at' },
  ...(props.singleAccount ? [] : [{ title: 'Account', key: 'account', sortable: false }]),
  { title: 'Transaction', key: 'details', sortable: false },
  { title: 'Amount', key: 'amountCents', align: 'end' as const },
  ...(props.narrow && !props.focusFee ? [] : [{ title: 'Fee', key: 'feeCents', align: 'end' as const }]),
  { title: 'Balance after', key: 'balanceAfterCents', align: 'end' as const, sortable: false },
], props.narrow
  ? { at: 104, account: 150, details: 230, amountCents: 112, feeCents: 84, balanceAfterCents: 116 }
  : { at: 118, account: 170, details: 280, amountCents: 112, feeCents: 84, balanceAfterCents: 116 }))

const sortBy = ref<{ key: string, order: 'asc' | 'desc' }[]>([{ key: 'at', order: 'desc' }])
const page = ref(1)
const itemsPerPage = ref(100)
const pageCount = computed(() => Math.max(1, Math.ceil(props.rows.length / itemsPerPage.value)))
const pagedRows = computed(() => [...props.rows].sort((left, right) => right.at - left.at).slice((page.value - 1) * itemsPerPage.value, page.value * itemsPerPage.value))

watch(() => props.resetKey, () => {
  page.value = 1
})

watch(pageCount, (count) => {
  if (page.value > count) page.value = count
})

function rowProps({ item }: { item: LedgerRow }): Record<string, unknown> {
  return { class: { 'ledger-row--new': item.fresh } }
}

function pick(row: LedgerRow): void {
  if (row.group) emit('drill', row)
  else emit('open', row)
}

function onRow(_event: Event, data: { item: LedgerRow }): void {
  pick(data.item)
}
</script>

<style scoped>
.ledger-table :deep(tbody tr) {
  cursor: pointer;
}

.ledger-table :deep(tr.ledger-row--new > td) {
  background: #f6f4ff;
}

.ledger-table :deep(tr.ledger-row--new > td:first-child) {
  box-shadow: inset 3px 0 0 var(--lm-primary);
}

.ledger-when {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
  min-width: 0;
}

.ledger-when small {
  color: var(--lm-primary-deep);
  font-size: 12px;
  max-width: 140px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ledger-time {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.ledger-new {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-block;
  font-size: 11px;
  font-weight: 700;
  line-height: 16px;
  margin-left: 6px;
  padding: 0 7px;
}

.ledger-account {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
  max-width: 200px;
  min-width: 0;
}

.ledger-account small {
  color: var(--lm-muted);
  font-size: 12px;
  padding-left: 16px;
}

.ledger-details {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.ledger-table--narrow .ledger-account {
  max-width: 150px;
}

.ledger-table--narrow .ledger-details__text {
  max-width: 200px;
}

.ledger-icon {
  align-items: center;
  background: color-mix(in srgb, var(--tone) 13%, #fff);
  border-radius: 9px;
  color: var(--tone);
  display: inline-flex;
  flex: 0 0 30px;
  height: 30px;
  justify-content: center;
}

.ledger-details__text {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
  max-width: 260px;
  min-width: 0;
}

.ledger-details__text strong {
  font-weight: 600;
}

.ledger-details__text small {
  color: var(--lm-muted);
  display: -webkit-box;
  font-size: 12px;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.ledger-muted {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.ledger-amount {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  white-space: nowrap;
}

.ledger-amount--in {
  color: var(--success-strong);
}

.ledger-amount--quiet {
  color: var(--lm-muted);
  font-weight: 500;
}

.ledger-fee {
  color: var(--lm-muted);
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.ledger-fee--focus {
  color: var(--success-strong);
  font-weight: 700;
}

.ledger-balance {
  color: var(--lm-muted);
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.ledger-phone__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.ledger-phone__main strong {
  font-size: 14px;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ledger-phone__main small {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.35;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ledger-phone__money {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.ledger-phone__money small {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>
