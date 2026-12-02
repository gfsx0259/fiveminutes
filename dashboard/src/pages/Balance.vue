<template>
  <div class="balance-page">
    <div class="page-head">
      <div>
        <h1>Balance</h1>
        <p>{{ takesDeposits ? 'Top up the account and take money out. Top-ups are credited once a manager finds the payment.' : 'Take your earnings out. A withdrawal is held from the balance until a manager sends it.' }}</p>
      </div>
      <div v-if="overview?.canManage" class="balance-page__actions">
        <UiButton v-if="takesDeposits" icon="mdi-plus" @click="open('deposit')">Add funds</UiButton>
        <UiButton variant="outline" icon="mdi-arrow-top-right" :disabled="(overview?.balanceCents ?? 0) < 100" @click="open('withdraw')">Withdraw</UiButton>
      </div>
    </div>

    <v-alert v-if="funds.error" type="error" variant="tonal" class="mb-4">{{ funds.error }}</v-alert>

    <FundsFigures :figures="figures" class="mb-4" />

    <UiTableCard title="Requests">
      <UiDataTable
        :headers="headers"
        :items="overview?.requests ?? []"
        :loading="funds.loading && !overview"
        item-value="id"
        hover
        no-data-text="No top-ups or withdrawals yet"
      >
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
          <StatusChip :status="item.status" :label="statusLabel(item)" :title="item.resolvedAt ? `${dateTime(item.resolvedAt)} · ${item.resolvedBy ?? ''}` : null" />
        </template>
        <template #item.requestedBy="{ item }">
          <span class="balance-page__who">{{ item.requestedBy }}</span>
        </template>
        <template #item.actions="{ item }">
          <UiButton
            v-if="item.status === 'pending' && overview?.canManage"
            variant="outline"
            size="small"
            :loading="cancelling === item.id"
            @click="cancel(item)"
          >
            Cancel
          </UiButton>
        </template>
      </UiDataTable>
    </UiTableCard>

    <DepositDialog v-model="depositOpen" :methods="depositMethods" />
    <WithdrawDialog v-model="withdrawOpen" :methods="overview?.methods ?? []" :balance-cents="overview?.balanceCents ?? 0" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import DepositDialog from '@/components/funds/DepositDialog.vue'
import FundsFigures, { type FundsFigure } from '@/components/funds/FundsFigures.vue'
import FundsKindLabel from '@/components/funds/FundsKindLabel.vue'
import FundsRequestDetails from '@/components/funds/FundsRequestDetails.vue'
import WithdrawDialog from '@/components/funds/WithdrawDialog.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showErrorToast, showToast } from '@/composables/useToast'
import { dateTime, money, statusLabel, type FundsAction, type FundsRequest } from '@/funds'
import { useFundsStore } from '@/stores/funds'
import { prepareTableHeaders } from '@/tableHeaders'

const route = useRoute()
const router = useRouter()
const funds = useFundsStore()
const depositOpen = ref(false)
const withdrawOpen = ref(false)
const cancelling = ref<string | null>(null)

const overview = computed(() => funds.overview)
const takesDeposits = computed(() => overview.value?.takesDeposits ?? false)
const depositMethods = computed(() => (overview.value?.methods ?? []).filter((method) => method.depositDetails))

const figures = computed((): FundsFigure[] => {
  const data = overview.value
  const pendingDeposits = (data?.requests ?? []).filter((request) => request.kind === 'deposit' && request.status === 'pending').length
  const held = (data?.requests ?? []).filter((request) => request.kind === 'withdrawal' && request.status === 'pending').length
  const items: FundsFigure[] = [
    { label: 'Available', value: money(data?.balanceCents ?? 0), note: takesDeposits.value ? 'Free to spend on leads and to withdraw' : 'Free to withdraw', icon: 'mdi-wallet-outline', main: true },
  ]
  if (takesDeposits.value) {
    items.push({ label: 'Top-ups in review', value: money(data?.pendingDepositCents ?? 0), note: pendingDeposits ? `${pendingDeposits} waiting for a manager` : 'Nothing waiting', icon: 'mdi-timer-sand' })
  }
  items.push({ label: 'Held for withdrawal', value: money(data?.heldCents ?? 0), note: held ? `${held} on the way out` : 'Nothing held', icon: 'mdi-lock-outline' })
  return items
})

const headers = prepareTableHeaders(
  [
    { title: 'Date', key: 'createdAt' },
    { title: 'Type', key: 'kind' },
    { title: 'Amount', key: 'amountCents', align: 'end' as const },
    { title: 'Details', key: 'details', sortable: false },
    { title: 'Status', key: 'status' },
    { title: 'By', key: 'requestedBy' },
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  ],
  { createdAt: 130, kind: 120, amountCents: 110, details: 300, status: 110, requestedBy: 180, actions: 100 },
)

function open(action: FundsAction): void {
  if (!overview.value?.canManage) return
  if (action === 'deposit' && takesDeposits.value) depositOpen.value = true
  if (action === 'withdraw') withdrawOpen.value = true
}

async function cancel(request: FundsRequest): Promise<void> {
  const sure = await confirmAction({
    title: `Cancel this ${request.kind === 'deposit' ? 'top-up' : 'withdrawal'}?`,
    text: request.kind === 'withdrawal' ? `${money(request.amountCents)} goes back to your balance.` : 'The manager will not check this payment.',
    confirmLabel: 'Cancel request',
  })
  if (!sure) return
  cancelling.value = request.id
  try {
    await funds.cancel(request.id)
    showToast('Request cancelled')
  } catch (failure) {
    showErrorToast(failure instanceof Error ? failure.message : 'The request was not cancelled')
  } finally {
    cancelling.value = null
  }
}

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

.balance-page__when,
.balance-page__who {
  color: var(--lm-muted);
  font-size: 13px;
  white-space: nowrap;
}

.balance-page__amount {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>
