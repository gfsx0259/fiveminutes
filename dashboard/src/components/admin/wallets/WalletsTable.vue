<template>
  <div v-if="list" class="wallets-list">
    <article v-for="row in rows" :key="row.id" class="wallets-list__item" :data-shared="row.sharedWith.length > 0" @click="emit('open', row)">
      <div class="wallets-list__top">
        <AccountLink :id="row.account.id" class="wallets-list__name" />
        <WalletStateChip :state="row.state" />
      </div>
      <WalletAddress :address="row.address" />
      <p class="wallets-list__meta">
        {{ row.network }} · {{ DIRECTION_TITLE[row.direction] }} · {{ stamp(row.addedAt) }}
        <template v-if="row.verifiedBy"> · by {{ nameOf(row.verifiedBy) }}</template>
      </p>
      <p v-if="row.sharedWith.length" class="wallets-list__shared"><v-icon icon="mdi-content-duplicate" size="14" />Also used by {{ row.sharedWith.map((item) => item.name).join(', ') }}</p>
      <p class="wallets-list__meta">
        <template v-if="row.usage.count">{{ row.usage.count }} transactions · {{ dollars(row.usage.totalCents / 100) }} · last {{ stamp(row.usage.last?.at ?? 0) }}</template>
        <template v-else>No transactions</template>
      </p>
      <p v-if="row.flagged" class="wallets-list__flag"><v-icon icon="mdi-flag" size="14" />Marked as suspicious</p>
      <div class="wallets-list__actions" @click.stop>
        <template v-if="row.state === 'pending' && row.direction === 'out'">
          <UiButton variant="outline" icon="mdi-close" @click="emit('reject', row)">Reject</UiButton>
          <UiButton icon="mdi-check" @click="emit('approve', row)">Approve</UiButton>
        </template>
        <UiButton variant="ghost" :icon="row.flagged ? 'mdi-flag-off-outline' : 'mdi-flag-outline'" @click="emit('suspicious', row)">{{ row.flagged ? 'Clear mark' : 'Suspicious' }}</UiButton>
      </div>
    </article>
    <slot v-if="rows.length === 0" name="empty" />
  </div>
  <UiDataTable
    v-else
    class="wallets-table"
    :headers="headers"
    :items="rows"
    :items-per-page="-1"
    :cell-copy="false"
    :row-props="rowProps"
    item-value="id"
    hover
    @click:row="onRow"
  >
    <template #item.address="{ item: raw }">
      <span class="wallets-table__address">
        <WalletAddress :address="rowOf(raw).address" />
        <small>{{ rowOf(raw).network }} · {{ DIRECTION_TITLE[rowOf(raw).direction] }}</small>
      </span>
    </template>
    <template #item.company="{ item: raw }"><AccountLink :id="rowOf(raw).account.id" /></template>
    <template #item.state="{ item: raw }">
      <span class="wallets-table__state">
        <span class="wallets-table__chips">
          <WalletStateChip :state="rowOf(raw).state" />
          <v-icon v-if="rowOf(raw).flagged" icon="mdi-flag" size="15" class="wallets-table__flag" title="Marked as suspicious" />
        </span>
        <small v-if="rowOf(raw).verifiedBy">by {{ nameOf(rowOf(raw).verifiedBy ?? '') }}</small>
      </span>
    </template>
    <template #item.addedAt="{ item: raw }">{{ stamp(rowOf(raw).addedAt) }}</template>
    <template #item.used="{ item: raw }">
      <span v-if="rowOf(raw).sharedWith.length" class="wallets-table__shared" :title="rowOf(raw).sharedWith.map((other) => other.name).join(', ')">
        <v-icon icon="mdi-content-duplicate" size="14" />{{ rowOf(raw).sharedWith.length + 1 }} companies
      </span>
      <span v-else class="wallets-table__one">1 company</span>
    </template>
    <template #item.usage="{ item: raw }">
      <span v-if="rowOf(raw).usage.count" class="wallets-table__usage">
        <b>{{ rowOf(raw).usage.count }} · {{ dollars(rowOf(raw).usage.totalCents / 100) }}</b>
        <small>last {{ stamp(rowOf(raw).usage.last?.at ?? 0) }}</small>
      </span>
      <span v-else class="wallets-table__one">No transactions</span>
    </template>
    <template #item.actions="{ item: raw }">
      <span class="wallets-table__actions" @click.stop>
        <template v-if="rowOf(raw).state === 'pending' && rowOf(raw).direction === 'out'">
          <UiIconButton icon="mdi-close" label="Reject wallet" @click="emit('reject', rowOf(raw))" />
          <UiIconButton icon="mdi-check" label="Approve wallet" @click="emit('approve', rowOf(raw))" />
        </template>
        <UiActionMenu :items="menuOf(rowOf(raw))" :menu-min-width="200" @select="emit('suspicious', rowOf(raw))">
          <template #activator="{ menuProps }">
            <UiIconButton v-bind="menuProps" icon="mdi-dots-horizontal" label="Wallet actions" />
          </template>
        </UiActionMenu>
      </span>
    </template>
    <template #no-data>
      <slot name="empty" />
    </template>
    <template #bottom><span /></template>
  </UiDataTable>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import AccountLink from '@/components/admin/AccountLink.vue'
import WalletAddress from '@/components/admin/wallets/WalletAddress.vue'
import WalletStateChip from '@/components/admin/wallets/WalletStateChip.vue'
import { DIRECTION_TITLE, type WalletRow } from '@/components/admin/wallets/walletModel'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { prepareTableHeaders } from '@/tableHeaders'
import { useCompactTableActions } from '@/viewport'

defineProps<{
  rows: WalletRow[]
  list: boolean
}>()

const emit = defineEmits<{
  approve: [row: WalletRow]
  reject: [row: WalletRow]
  suspicious: [row: WalletRow]
  open: [row: WalletRow]
}>()

const demo = useAdminDemoStore()

const narrow = useCompactTableActions()

const headers = computed(() => prepareTableHeaders([
  { title: 'Address', key: 'address', sortable: false },
  { title: 'Company', key: 'company', sortable: false },
  { title: 'State', key: 'state', sortable: false },
  { title: 'Added', key: 'addedAt', sortable: false },
  { title: 'Used by', key: 'used', sortable: false },
  { title: 'Transactions', key: 'usage', sortable: false },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
].filter((header) => !narrow.value || header.key !== 'addedAt'), { address: 184, company: 152, state: 136, addedAt: 120, used: 112, usage: 144, actions: 110 }))

function rowOf(item: unknown): WalletRow {
  return item as WalletRow
}

function nameOf(email: string): string {
  return demo.world.managers.find((manager) => manager.email === email)?.name ?? email
}

function menuOf(row: WalletRow): UiActionMenuItem[] {
  return [{ id: 'suspicious', title: row.flagged ? 'Clear suspicious mark' : 'Mark as suspicious', icon: row.flagged ? 'mdi-flag-off-outline' : 'mdi-flag-outline' }]
}

function onRow(_event: Event, row: { item: WalletRow }): void {
  emit('open', row.item)
}

function rowProps(data: { item: WalletRow }): Record<string, unknown> {
  return { class: data.item.sharedWith.length ? 'wallets-table__row--shared' : '' }
}
</script>

<style scoped>
.wallets-table__address {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.wallets-table__address small,
.wallets-table__one {
  color: var(--lm-muted);
  font-size: 12px;
}

.wallets-table__usage {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.wallets-table__usage small {
  color: var(--lm-muted);
  font-size: 12px;
}

:deep(.wallets-table tbody tr) {
  cursor: pointer;
}

.wallets-table__state {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.wallets-table__state small {
  color: var(--lm-muted);
  font-size: 12px;
}

.wallets-table__chips,
.wallets-table__actions {
  align-items: center;
  display: inline-flex;
  gap: 8px;
}

.wallets-table__actions {
  justify-content: flex-end;
}

.wallets-table__flag {
  color: #d6324f;
}

.wallets-table__shared {
  align-items: center;
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
  padding: 3px 9px;
  white-space: nowrap;
}

:deep(.wallets-table__row--shared > td) {
  background: #fffaf0 !important;
}

:deep(.wallets-table__row--shared > td:first-child) {
  box-shadow: inset 3px 0 0 #f0b429;
}

.wallets-list {
  display: flex;
  flex-direction: column;
}

.wallets-list__item {
  cursor: pointer;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 14px 2px;
}

.wallets-list__item[data-shared='true'] {
  background: #fffaf0;
  margin: 0 -2px;
  padding: 14px 8px;
}

.wallets-list__top {
  align-items: center;
  display: flex;
  gap: 10px;
  justify-content: space-between;
}

.wallets-list__name {
  font-weight: 700;
}

.wallets-list__meta,
.wallets-list__shared,
.wallets-list__flag {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  gap: 5px;
  margin: 0;
}

.wallets-list__shared {
  color: var(--yellow-strong);
}

.wallets-list__flag {
  color: #b3263f;
}

.wallets-list__actions {
  display: flex;
  gap: 8px;
  margin-top: 4px;
}

.wallets-list__actions > * {
  flex: 1 1 0;
}
</style>
