<template>
  <template v-if="mobile">
    <UiRowList :items="pagedRows" item-key="id" clickable @pick="emit('open', $event.id)">
      <template #row="{ item }">
        <AccountAvatar :name="item.name" :role="item.role" />
        <span class="accounts-phone__main">
          <strong>{{ item.name }}</strong>
          <span class="accounts-phone__meta">{{ ROLE_TITLE[item.role] }} · {{ item.stageTitle }}</span>
          <AccountStatusCell :row="item" compact />
        </span>
        <span class="accounts-phone__money">
          <b>{{ dollars(item.balanceCents / 100) }}</b>
          <small v-if="item.runway !== null" :data-tone="runwayTone(item.runway)">{{ runwayText(item.runway) }}</small>
          <small v-else>{{ dollars(item.moneyCents / 100) }} {{ item.role === 'partner' ? 'spent' : 'earned' }}</small>
          <RiskPill :risk="item.risk" />
        </span>
      </template>
      <template #empty>
        <AccountsEmpty :role="role" :filtered="filtered" @reset="emit('reset')" @invite="emit('invite')" />
      </template>
    </UiRowList>
    <UiTablePagination
      v-if="rows.length > perPage"
      :page="page"
      :page-count="pageCount"
      :items-length="rows.length"
      :items-per-page="perPage"
      :items-per-page-options="[50, 100, 200]"
      @update:page="page = $event"
      @update:items-per-page="perPage = $event"
    />
  </template>
  <div v-else class="accounts-table">
    <UiDataTable
      v-model:page="page"
      v-model:items-per-page="perPage"
      v-model:sort-by="sortBy"
      :headers="headers"
      :items="rows"
      :items-per-page-options="[50, 100, 200]"
      item-value="id"
      hover
      :cell-copy="false"
      @click:row="onRow"
    >
      <template #item.name="{ item }">
        <button type="button" class="accounts-table__account" @click.stop="emit('open', item.id)">
          <AccountAvatar :name="item.name" :role="item.role" />
          <span>
            <strong>{{ item.name }}</strong>
            <small>{{ item.email }}</small>
          </span>
        </button>
      </template>
      <template #item.role="{ item }">
        <span class="accounts-table__type" :data-role="item.role">{{ typeTitle(item) }}</span>
      </template>
      <template #item.stageDays="{ item }">
        <span class="accounts-table__stack">
          <b>{{ item.stageTitle }}</b>
          <small :data-tone="stalled(item) ? 'warning' : ''">{{ item.stageDays === 0 ? 'Today' : `${item.stageDays} d in stage` }}</small>
        </span>
      </template>
      <template #item.managerName="{ item }">
        <span v-if="item.managerName" class="accounts-table__manager" :title="item.managerName">{{ item.managerName }}</span>
        <span v-else class="accounts-table__muted">Unassigned</span>
      </template>
      <template #item.status="{ item }">
        <AccountStatusCell :row="item" compact stack />
      </template>
      <template #item.balanceCents="{ item }">
        <span class="accounts-table__stack accounts-table__stack--end">
          <b>{{ dollars(item.balanceCents / 100) }}</b>
          <small v-if="item.runway !== null" :data-tone="runwayTone(item.runway)" :title="`About ${dollars(item.dailyCents / 100)} a day, 7-day average`">{{ runwayText(item.runway) }}</small>
          <small v-else-if="item.heldCents > 0" data-tone="warning">{{ dollars(item.heldCents / 100) }} held</small>
        </span>
      </template>
      <template #item.moneyCents="{ item }">
        <span class="accounts-table__stack accounts-table__stack--end" :class="{ 'accounts-table__muted': item.moneyCents === 0 }">
          <b>{{ dollars(item.moneyCents / 100) }}</b>
          <small>{{ item.role === 'partner' ? 'spent' : 'earned' }}</small>
        </span>
      </template>
      <template #item.lastLeadAt="{ item }">
        <span class="accounts-table__when" :class="{ 'accounts-table__muted': item.lastLeadAt === null }" :title="item.lastLeadAt === null ? undefined : stamp(item.lastLeadAt)">{{ when(item.lastLeadAt, now) }}</span>
      </template>
      <template #item.risk="{ item }">
        <RiskPill :risk="item.risk" />
      </template>
      <template #item.actions="{ item }">
        <span class="accounts-table__menu" @click.stop>
          <UiActionMenu :items="rowMenuOf(item.account)" :menu-min-width="210" @select="emit('action', item.account, $event as AccountAction)">
            <template #activator="{ menuProps }">
              <UiIconButton v-bind="menuProps" icon="mdi-dots-horizontal" :label="`Actions for ${item.name}`" />
            </template>
          </UiActionMenu>
        </span>
      </template>
      <template #no-data>
        <AccountsEmpty :role="role" :filtered="filtered" @reset="emit('reset')" @invite="emit('invite')" />
      </template>
      <template #bottom>
        <UiTablePagination
          :page="page"
          :page-count="pageCount"
          :items-length="rows.length"
          :items-per-page="perPage"
          :items-per-page-options="[50, 100, 200]"
          @update:page="page = $event"
          @update:items-per-page="perPage = $event"
        />
      </template>
    </UiDataTable>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ROLE_TITLE, type DemoAccount, type DemoRisk } from '@/adminDemo'
import AccountAvatar from '@/components/admin/accounts/AccountAvatar.vue'
import AccountsEmpty from '@/components/admin/accounts/AccountsEmpty.vue'
import RiskPill from '@/components/admin/accounts/RiskPill.vue'
import AccountStatusCell from '@/components/admin/accounts/AccountStatusCell.vue'
import {
  runwayText,
  runwayTone,
  type AccountAction,
  type AccountRow,
  type ListType,
  when,
} from '@/components/admin/accounts/accountFacts'
import { rowMenuOf } from '@/components/admin/accounts/accountMenu'
import { useNow } from '@/components/admin/accounts/useNow'
import UiActionMenu from '@/components/ui/UiActionMenu.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { prepareTableHeaders } from '@/tableHeaders'
import { useCompactTableActions, useViewport } from '@/viewport'

const props = defineProps<{
  role: ListType
  rows: AccountRow[]
  filtered: boolean
}>()

const emit = defineEmits<{
  open: [id: string]
  action: [account: DemoAccount, action: AccountAction]
  reset: []
  invite: []
}>()

const { mobile } = useViewport()
const narrow = useCompactTableActions()
const NARROW_HIDDEN = new Set(['managerName', 'lastLeadAt'])
const demo = useAdminDemoStore()
const MONEY_TITLE: Record<ListType, string> = { all: 'Money', partner: 'Spend', buyer: 'Earned' }
const now = useNow()
const page = ref(1)
const perPage = ref(50)
const sortBy = ref<{ key: string, order: 'asc' | 'desc' }[]>([])

const pageCount = computed(() => Math.max(1, Math.ceil(props.rows.length / perPage.value)))
const pagedRows = computed(() => props.rows.slice((page.value - 1) * perPage.value, page.value * perPage.value))

const nullable = (left: number | null, right: number | null): number => (left ?? -1) - (right ?? -1)

const riskSort = (left: DemoRisk, right: DemoRisk): number => left.score - right.score

const headers = computed(() => prepareTableHeaders([
  { title: 'Company', key: 'name' },
  { title: 'Type', key: 'role' },
  { title: 'Stage', key: 'stageDays' },
  { title: 'Manager', key: 'managerName' },
  { title: 'Status', key: 'status', sortable: false },
  { title: 'Risk', key: 'risk', sort: riskSort },
  { title: 'Balance', key: 'balanceCents', align: 'end' as const },
  { title: MONEY_TITLE[props.role], key: 'moneyCents', align: 'end' as const },
  { title: 'Last activity', key: 'lastLeadAt', sort: nullable },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
].filter((header) => !narrow.value || !NARROW_HIDDEN.has(header.key)), { name: 172, role: 74, stageDays: 108, managerName: 100, status: 98, risk: 78, balanceCents: 96, moneyCents: 96, lastLeadAt: 88, actions: 44 }))

watch(() => props.role, () => {
  page.value = 1
  sortBy.value = []
})

watch(pageCount, (value) => {
  if (page.value > value) page.value = value
})

function typeTitle(row: AccountRow): string {
  return ROLE_TITLE[row.role]
}

function stalled(row: AccountRow): boolean {
  const stage = demo.world.pipelines[row.role].find((item) => item.id === row.account.stage)
  return !!stage && stage.stallDays > 0 && row.stageDays >= stage.stallDays
}

function onRow(_event: Event, row: { item: AccountRow }): void {
  emit('open', row.item.id)
}
</script>

<style scoped>
.accounts-table :deep(tbody tr) {
  cursor: pointer;
}

.accounts-table :deep(tbody td) {
  padding-block: 5px !important;
}

.accounts-table :deep(tbody td:not(.ui-col-sticky-end)),
.accounts-table :deep(thead th:not(.ui-col-sticky-end)) {
  padding-inline: 10px !important;
}

.accounts-table :deep(tbody td:first-child),
.accounts-table :deep(thead th:first-child) {
  padding-inline-start: 14px !important;
}

.accounts-table__account {
  align-items: center;
  background: none;
  border: 0;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 10px;
  max-width: 184px;
  min-width: 0;
  padding: 0;
  text-align: left;
}

@media (min-width: 1600px) {
  .accounts-table__account {
    max-width: 300px;
  }
}

.accounts-table__account > span {
  display: flex;
  flex-direction: column;
  line-height: 1.3;
  min-width: 0;
}

.accounts-table__account strong {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
}

.accounts-table__account small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.accounts-table__account:hover strong,
.accounts-table__account:focus-visible strong {
  color: var(--lm-primary-deep);
  text-decoration: underline;
}

.accounts-table__account:focus-visible {
  outline: none;
}

.accounts-table__stack {
  display: inline-flex;
  flex-direction: column;
  gap: 1px;
  line-height: 1.3;
}

.accounts-table__stack--end {
  align-items: flex-end;
}

.accounts-table__stack b {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.accounts-table__stack small,
.accounts-phone__money small {
  color: var(--lm-muted);
  font-size: 12px;
  white-space: nowrap;
}

small[data-tone='danger'] {
  color: #b82732 !important;
  font-weight: 600;
}

small[data-tone='warning'] {
  color: var(--yellow-strong) !important;
  font-weight: 600;
}

.accounts-table__num {
  font-variant-numeric: tabular-nums;
}

.accounts-table__muted {
  color: var(--lm-muted);
}






.accounts-table__type {
  color: var(--lavender-strong);
  font-weight: 600;
}

.accounts-table__type[data-role='buyer'] {
  color: var(--success-strong);
}

.accounts-table__manager {
  display: block;
  max-width: 100px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.accounts-table__when {
  white-space: nowrap;
}



.accounts-table__menu {
  display: inline-flex;
}

.accounts-phone__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.accounts-phone__main strong {
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.accounts-phone__money {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  gap: 2px;
}

.accounts-phone__meta {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.accounts-phone__money b {
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>
