<template>
  <div class="balance-page">
    <div class="page-head">
      <div>
        <h1>Balance</h1>
        <p>{{ takesDeposits ? 'Top up your account and keep track of payments, requests and transactions.' : 'Withdraw your earnings and keep track of payments, requests and transactions.' }}</p>
      </div>
      <div v-if="overview?.canManage" class="balance-page__actions">
        <UiButton v-if="takesDeposits" icon="mdi-plus" @click="open('deposit')">Add funds</UiButton>
        <UiButton :variant="takesDeposits ? 'outline' : 'primary'" icon="mdi-arrow-top-right" :disabled="(overview?.balanceCents ?? 0) < 100" @click="open('withdraw')">Withdraw</UiButton>
      </div>
    </div>

    <FundsFigures :figures="figures" :loading="!overview" class="mb-6" />

    <UiBanner
      v-for="notice in pendingNotices"
      :key="notice.id"
      class="mb-4"
      tone="info"
      :icon="notice.icon"
      :title="notice.title"
      :text="notice.text"
    >
      <UiButton variant="outline" @click="selected = notice.request">View request</UiButton>
    </UiBanner>

    <UiTableCard title="Requests">
      <template v-if="!takesDeposits" #actions>
        <FundsRequestTools v-model:search="search" v-model:status="status" :deposits="false" />
      </template>
      <div v-if="takesDeposits" class="balance-page__toolbar">
        <UiSegmented v-model="kind" :items="kindTabs" variant="tabs" />
        <FundsRequestTools v-model:search="search" v-model:status="status" deposits />
      </div>
      <template v-if="mobile">
        <UiRowList :items="pagedRequests" item-key="id" :loading="!overview" clickable @pick="selected = $event">
          <template #row="{ item }">
            <FundsKindLabel :kind="item.kind" class="balance-page__phone-kind" />
            <span class="balance-page__phone-main">
              <strong>{{ money(item.settledCents ?? item.amountCents) }}</strong>
              <small>{{ dateTime(item.createdAt) }} · {{ item.methodLabel }}</small>
            </span>
            <StatusChip :status="item.status" :label="statusLabel(item)" />
          </template>
          <template #empty>
            <TableFilterEmpty
              :noun="takesDeposits ? 'top-ups' : 'withdrawals'"
              :unit="takesDeposits ? 'top-up' : 'withdrawal'"
              :filtered="(overview?.requests.length ?? 0) > 0"
              empty-icon="mdi-wallet-outline"
              :empty-title="takesDeposits ? 'No top-ups yet' : 'No withdrawals yet'"
              filter-text="Try another tab, status or search."
              @reset="resetFilters"
            />
          </template>
        </UiRowList>
        <UiTablePagination
          :page="page"
          :page-count="pageCount"
          :items-length="requests.length"
          :items-per-page="itemsPerPage"
          @update:page="page = $event"
          @update:items-per-page="itemsPerPage = $event"
        />
      </template>
      <UiDataTable
        v-else
        v-model:page="page"
        v-model:items-per-page="itemsPerPage"
        :headers="headers"
        :items="requests"
        :loading="funds.loading && !overview"
        item-value="id"
        hover
        class="balance-page__table"
        :cell-copy="false"
        @click:row="openRow"
      >
        <template #no-data>
          <TableFilterEmpty
            :noun="takesDeposits ? 'top-ups' : 'withdrawals'"
            :unit="takesDeposits ? 'top-up' : 'withdrawal'"
            :filtered="(overview?.requests.length ?? 0) > 0"
            empty-icon="mdi-wallet-outline"
            :empty-title="takesDeposits ? 'No top-ups yet' : 'No withdrawals yet'"
            :empty-text="takesDeposits ? 'Send a top-up request and it shows up here with every step until the money is on your balance.' : 'Withdraw your earnings and follow the request here until it is paid.'"
            filter-text="Try another tab, status or search."
            @reset="resetFilters"
          >
            <UiButton v-if="takesDeposits && overview?.canManage" icon="mdi-plus" @click="open('deposit')">Add funds</UiButton>
          </TableFilterEmpty>
        </template>
        <template #item.createdAt="{ item }">
          <span class="balance-page__when">{{ dateTime(item.createdAt) }}</span>
        </template>
        <template #item.kind="{ item }">
          <FundsKindLabel :kind="item.kind" />
        </template>
        <template #item.amountCents="{ item }">
          <strong class="balance-page__amount">{{ money(item.settledCents ?? item.amountCents) }}</strong>
        </template>
        <template #item.details="{ item }">
          <FundsRequestDetails :request="item" />
        </template>
        <template #item.status="{ item }">
          <StatusChip dot :status="item.status" :label="statusLabel(item)" :title="item.resolvedAt ? `${dateTime(item.resolvedAt)} · ${item.resolvedBy ?? ''}` : null" />
        </template>
        <template #item.requestedBy="{ item }">
          <span class="balance-page__who" :title="item.requestedBy">{{ item.requestedBy }}</span>
        </template>
        <template #item.actions="{ item }">
          <UiActionMenu v-if="actionsOf(item).length" :items="actionsOf(item)" :menu-min-width="220" @select="act(item, $event)">
            <template #activator="{ menuProps }">
              <UiIconButton v-bind="menuProps" icon="mdi-dots-horizontal" label="Actions" />
            </template>
          </UiActionMenu>
        </template>
        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="requests.length"
            :items-per-page="itemsPerPage"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <FundsRequestSheet :request="selected" :can-cancel="overview?.canManage ?? false" @close="selected = null" @cancel="cancelFromSheet" @retry="retry" />
    <DepositDialog v-model="depositOpen" :preset="depositPreset" :methods="depositMethods" />
    <WithdrawDialog v-model="withdrawOpen" :methods="overview?.methods ?? []" :balance-cents="overview?.balanceCents ?? 0" :reserved-cents="overview?.reservedCents ?? 0" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import DepositDialog from '@/components/funds/DepositDialog.vue'
import FundsFigures, { type FundsFigure } from '@/components/funds/FundsFigures.vue'
import FundsKindLabel from '@/components/funds/FundsKindLabel.vue'
import FundsRequestDetails from '@/components/funds/FundsRequestDetails.vue'
import FundsRequestSheet from '@/components/funds/FundsRequestSheet.vue'
import FundsRequestTools from '@/components/funds/FundsRequestTools.vue'
import WithdrawDialog from '@/components/funds/WithdrawDialog.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { useViewport } from '@/viewport'
import { confirmAction } from '@/composables/useConfirm'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { showErrorToast, showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import {
  dateTime,
  destinationLabel,
  matchesSearch,
  money,
  referenceLabel,
  statusLabel,
  type FundsAction,
  type FundsRequest,
} from '@/funds'
import { useFundsStore } from '@/stores/funds'
import { prepareTableHeaders } from '@/tableHeaders'

const route = useRoute()
const router = useRouter()
const funds = useFundsStore()
useLoadErrorToast(computed(() => funds.error), () => funds.load())
const depositOpen = ref(false)
const withdrawOpen = ref(false)
const kind = ref('all')
const status = ref('all')
const search = ref('')
const page = ref(1)
const itemsPerPage = ref(100)

const overview = computed(() => funds.overview)
const takesDeposits = computed(() => overview.value?.takesDeposits ?? false)
const depositMethods = computed(() => (overview.value?.methods ?? []).filter((method) => method.depositDetails))

const kindTabs = [
  { title: 'All', value: 'all' },
  { title: 'Top-ups', value: 'deposit' },
  { title: 'Withdrawals', value: 'withdrawal' },
]

const requests = computed(() => (overview.value?.requests ?? [])
  .filter((request) => kind.value === 'all' || request.kind === kind.value)
  .filter((request) => status.value === 'all' || request.status === status.value)
  .filter((request) => matchesSearch(request, search.value)))

const pageCount = computed(() => Math.max(1, Math.ceil(requests.value.length / itemsPerPage.value)))
const { mobile } = useViewport()
const pagedRequests = computed(() => requests.value.slice((page.value - 1) * itemsPerPage.value, page.value * itemsPerPage.value))

watch([kind, status, search], () => {
  page.value = 1
})

const figures = computed((): FundsFigure[] => {
  const data = overview.value
  const all = data?.requests ?? []
  const waiting = all.filter((request) => request.status === 'pending').length
  const since = Date.now() - 30 * 86_400_000
  const paidOut = all
    .filter((request) => request.kind === 'withdrawal' && request.status === 'completed' && Date.parse(request.resolvedAt ?? request.createdAt) >= since)
    .reduce((total, request) => total + (request.settledCents ?? request.amountCents), 0)
  const lastTopUp = all
    .filter((request) => request.kind === 'deposit' && request.status === 'completed')
    .sort((left, right) => Date.parse(right.resolvedAt ?? right.createdAt) - Date.parse(left.resolvedAt ?? left.createdAt))[0]
  const third: FundsFigure = takesDeposits.value
    ? {
        label: 'Last top-up',
        value: lastTopUp ? money(lastTopUp.settledCents ?? lastTopUp.amountCents) : '—',
        note: lastTopUp ? `Credited ${dateTime(lastTopUp.resolvedAt)}` : 'No top-ups yet',
        icon: 'mdi-wallet-plus-outline',
      }
    : {
        label: 'Paid out',
        value: money(paidOut),
        note: 'In the last 30 days',
        icon: 'mdi-bank-transfer-out',
      }
  return [
    {
      label: 'Available balance',
      value: money(data?.balanceCents ?? 0),
      note: takesDeposits.value ? 'Leads are charged from it as they arrive' : 'Free to withdraw',
      icon: 'mdi-wallet-outline',
      hero: true,
    },
    {
      label: 'Pending requests',
      value: money((data?.pendingDepositCents ?? 0) + (data?.heldCents ?? 0)),
      note: waiting ? `${waiting} awaiting approval` : 'Nothing awaiting approval',
      icon: 'mdi-timer-sand',
    },
    third,
  ]
})

const selected = ref<FundsRequest | null>(null)

function resetFilters(): void {
  kind.value = 'all'
  status.value = 'all'
  search.value = ''
  page.value = 1
}

function openRow(event: Event, row: { item: FundsRequest }): void {
  const target = event.target instanceof Element ? event.target : null
  if (target?.closest('button, a, [role="button"], .copyable-text, .v-overlay')) return
  selected.value = row.item
}

const showBy = computed(() => new Set((overview.value?.requests ?? []).map((request) => request.requestedBy)).size > 1)

const headers = computed(() => prepareTableHeaders(
  [
    { title: 'Date', key: 'createdAt' },
    { title: 'Type', key: 'kind' },
    { title: 'Amount', key: 'amountCents', align: 'end' as const },
    { title: 'Details', key: 'details', sortable: false },
    { title: 'Status', key: 'status' },
    ...(showBy.value ? [{ title: 'By', key: 'requestedBy' }] : []),
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  ],
  { createdAt: 120, kind: 110, amountCents: 110, details: 260, status: 120, requestedBy: 170, actions: 56 },
))

const pendingNotices = computed(() => (overview.value?.requests ?? [])
  .filter((request) => request.status === 'pending')
  .slice(0, 2)
  .map((request) => ({
    id: request.id,
    request,
    icon: request.kind === 'deposit' ? 'mdi-timer-sand' : 'mdi-bank-transfer-out',
    title: request.kind === 'deposit'
      ? `Your top-up of ${money(request.amountCents)} is in review`
      : `Your withdrawal of ${money(request.amountCents)} is held for the payout`,
    text: request.kind === 'deposit'
      ? 'We check that the payment arrived and credit it to your balance. Nothing else to do on your side.'
      : 'A manager checks the request and sends the money. If it is rejected or you cancel it, the money comes back.',
  })))

function open(action: FundsAction): void {
  if (!overview.value?.canManage) return
  if (action === 'deposit' && takesDeposits.value) depositOpen.value = true
  if (action === 'withdraw') withdrawOpen.value = true
}

function actionsOf(request: FundsRequest): UiActionMenuItem[] {
  const items: UiActionMenuItem[] = []
  if (request.reference) items.push({ id: 'reference', title: `Copy ${referenceLabel(request.method).toLowerCase()}`, icon: 'mdi-content-copy' })
  if (request.destination) items.push({ id: 'destination', title: `Copy ${destinationLabel(request.method).toLowerCase()}`, icon: 'mdi-content-copy' })
  if (request.payoutReference) items.push({ id: 'payout', title: 'Copy payout reference', icon: 'mdi-content-copy' })
  if (request.status === 'pending' && overview.value?.canManage) items.push({ id: 'cancel', title: 'Cancel request', icon: 'mdi-close-circle-outline' })
  return items
}

async function act(request: FundsRequest, action: string): Promise<void> {
  if (action === 'cancel') {
    await cancel(request)
    return
  }
  const value = { reference: request.reference, destination: request.destination, payout: request.payoutReference }[action] ?? ''
  showToast(value && await copyText(value) ? 'Copied' : 'Copy unavailable')
}

const depositPreset = ref<{ method: string, amountCents: number } | null>(null)

function retry(request: FundsRequest): void {
  selected.value = null
  if (request.kind === 'deposit') {
    depositPreset.value = { method: request.method, amountCents: request.amountCents }
    depositOpen.value = true
  } else {
    withdrawOpen.value = true
  }
}

async function cancelFromSheet(request: FundsRequest): Promise<void> {
  selected.value = null
  await cancel(request)
}

async function cancel(request: FundsRequest): Promise<void> {
  const sure = await confirmAction({
    title: `Cancel this ${request.kind === 'deposit' ? 'top-up' : 'withdrawal'}?`,
    text: request.kind === 'withdrawal' ? `${money(request.amountCents)} goes back to your balance.` : 'The manager will not check this payment.',
    confirmLabel: 'Cancel request',
  })
  if (!sure) return
  try {
    await funds.cancel(request.id)
    showToast('Request cancelled')
  } catch (failure) {
    showErrorToast(failure instanceof Error ? failure.message : 'The request was not cancelled')
  }
}

watch(depositOpen, (value) => {
  if (!value) depositPreset.value = null
})

watch(() => [route.query.request, overview.value] as const, ([id, loaded]) => {
  if (typeof id !== 'string' || !loaded) return
  selected.value = loaded.requests.find((request) => request.id === id) ?? null
  void router.replace({ query: { ...route.query, request: undefined } })
}, { immediate: true })

watch(() => [route.query.action, overview.value] as const, ([action]) => {
  if (!overview.value || (action !== 'deposit' && action !== 'withdraw')) return
  open(action)
  void router.replace({ query: { ...route.query, action: undefined } })
})

onMounted(() => {
  void funds.load()
})
</script>

<style scoped>
.balance-page__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.balance-page__toolbar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: space-between;
  margin-bottom: 14px;
}

.balance-page__phone-kind {
  flex: 0 0 auto;
}

.balance-page__phone-main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.balance-page__phone-main strong {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.balance-page__phone-main small {
  color: var(--lm-muted);
  font-size: 12px;
}

.balance-page__table :deep(tbody tr) {
  cursor: pointer;
}

.balance-page__when,
.balance-page__who {
  color: var(--lm-muted);
  display: block;
  font-size: 13px;
  max-width: 160px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.balance-page__amount {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>
