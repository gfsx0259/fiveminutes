<template>
  <div class="balances-page">
    <div class="page-head">
      <div>
        <h1>Balances</h1>
        <p>Top-ups and withdrawals of partners and affiliates. A top-up is credited when you approve it, a withdrawal stays held until you mark it paid or reject it.</p>
      </div>
      <UiSegmented v-model="view" :items="views" />
    </div>

    <FundsFigures :figures="figures" class="mb-4" />

    <UiTableCard v-if="view === 'review' || view === 'all'" :title="view === 'review' ? 'Waiting for you' : 'All requests'">
      <template #actions>
        <UiSelect v-model="kind" :items="kindItems" compact class="balances-page__kind-filter" />
      </template>
      <ul v-if="mobile && requests.length" class="balances-page__cards">
        <li v-for="item in requests" :key="item.id" class="balances-page__card">
          <header>
            <span class="balances-page__account">
              <AccountLink v-if="companies.account(item.account?.id)" :id="item.account?.id" />
              <strong v-else>{{ item.account?.email || '—' }}</strong>
              <small>{{ dateTime(item.createdAt) }}</small>
            </span>
            <span class="balances-page__sum">
              <strong class="balances-page__amount">{{ money(item.settledCents ?? item.amountCents) }}</strong>
              <FundsKindLabel :kind="item.kind" />
            </span>
          </header>
          <FundsRequestDetails :request="item" />
          <StatusChip v-if="item.status !== 'pending'" :status="item.status" :label="statusLabel(item)" />
          <span v-else class="balances-page__decide">
            <UiButton v-if="walletBlocks(item)" size="small" icon="mdi-shield-check-outline" :to="`/wallets?wallet=${item.walletId}`">Check the wallet</UiButton>
            <UiButton v-else size="small" :icon="item.kind === 'deposit' ? 'mdi-check' : 'mdi-send-check-outline'" @click="decide(item, item.kind === 'deposit' ? 'approve' : 'paid')">
              {{ item.kind === 'deposit' ? 'Credit' : 'Mark paid' }}
            </UiButton>
            <UiButton size="small" variant="outline" @click="decide(item, 'reject')">Reject</UiButton>
          </span>
        </li>
      </ul>
      <UiDataTable
        v-else
        v-model:page="requestPage"
        v-model:items-per-page="requestPerPage"
        :headers="requestHeaders"
        :items="requests"
        :loading="desk.loading && !desk.desk"
        item-value="id"
        hover
        :no-data-text="view === 'review' ? 'Nothing to check' : 'No requests yet'"
      >
        <template #item.createdAt="{ item }">
          <span class="balances-page__muted">{{ dateTime(item.createdAt) }}</span>
        </template>
        <template #item.account="{ item }">
          <span class="balances-page__account">
            <AccountLink v-if="companies.account(item.account?.id)" :id="item.account?.id" />
            <strong v-else>{{ item.account?.email || '—' }}</strong>
            <small>{{ roleTitle(item.account?.role) }} · by {{ item.requestedBy }}</small>
          </span>
        </template>
        <template #item.amountCents="{ item }">
          <span class="balances-page__sum">
            <strong class="balances-page__amount">{{ money(item.settledCents ?? item.amountCents) }}</strong>
            <FundsKindLabel :kind="item.kind" />
          </span>
        </template>
        <template #item.details="{ item }">
          <FundsRequestDetails :request="item" />
        </template>
        <template #item.status="{ item }">
          <span class="balances-page__status">
            <StatusChip :status="item.status" :label="statusLabel(item)" :title="item.resolvedAt ? `${dateTime(item.resolvedAt)} · ${item.resolvedBy ?? ''}` : null" />
            <span v-if="item.status === 'pending'" class="balances-page__decide">
              <UiButton v-if="walletBlocks(item)" size="small" icon="mdi-shield-check-outline" :to="`/wallets?wallet=${item.walletId}`">Check the wallet</UiButton>
              <UiButton v-else size="small" :icon="item.kind === 'deposit' ? 'mdi-check' : 'mdi-send-check-outline'" @click="decide(item, item.kind === 'deposit' ? 'approve' : 'paid')">
                {{ item.kind === 'deposit' ? 'Credit' : 'Mark paid' }}
              </UiButton>
              <UiButton size="small" variant="outline" @click="decide(item, 'reject')">Reject</UiButton>
            </span>
          </span>
        </template>
        <template #bottom>
          <UiTablePagination
            :page="requestPage"
            :page-count="Math.max(1, Math.ceil(requests.length / requestPerPage))"
            :items-length="requests.length"
            :items-per-page="requestPerPage"
            @update:page="requestPage = $event"
            @update:items-per-page="requestPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <UiTableCard v-else-if="view === 'accounts'" title="Accounts">
      <UiDataTable
        v-model:page="accountPage"
        v-model:items-per-page="accountPerPage"
        :headers="accountHeaders"
        :items="desk.desk?.accounts ?? []"
        :loading="desk.loading && !desk.desk"
        item-value="id"
        hover
      >
        <template #item.email="{ item }">
          <span class="balances-page__account">
            <AccountLink v-if="companies.account(item.id)" :id="item.id" />
            <small>{{ item.email }}</small>
          </span>
        </template>
        <template #item.role="{ item }">
          <span class="balances-page__role">{{ roleTitle(item.role) }}</span>
        </template>
        <template #item.balanceCents="{ item }">
          <strong class="balances-page__amount">{{ money(item.balanceCents) }}</strong>
        </template>
        <template #item.pendingDepositCents="{ item }">
          <span class="balances-page__amount" :class="{ 'balances-page__muted': !item.pendingDepositCents }">{{ item.pendingDepositCents ? money(item.pendingDepositCents) : '—' }}</span>
        </template>
        <template #item.heldCents="{ item }">
          <span class="balances-page__amount" :class="{ 'balances-page__muted': !item.heldCents }">{{ item.heldCents ? money(item.heldCents) : '—' }}</span>
        </template>
        <template #bottom>
          <UiTablePagination
            :page="accountPage"
            :page-count="Math.max(1, Math.ceil((desk.desk?.accounts.length ?? 0) / accountPerPage))"
            :items-length="desk.desk?.accounts.length ?? 0"
            :items-per-page="accountPerPage"
            @update:page="accountPage = $event"
            @update:items-per-page="accountPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <FailedMessages v-else-if="view === 'failed'" />

    <UiCard v-else title="Payment details" subtitle="What partners see when they top up. A method without details is closed for top-ups.">
      <form class="balances-page__details" @submit.prevent="saveDetails">
        <UiField v-for="method in desk.desk?.methods ?? []" :key="method.id" :label="method.label">
          <UiTextarea
            v-model="details[method.id]"
            :placeholder="method.id === 'wire' ? 'Beneficiary, IBAN, SWIFT, bank, purpose of payment' : 'Wallet address in this network'"
          />
        </UiField>
        <div>
          <UiButton icon="mdi-content-save-outline" :loading="saving" @click="saveDetails">Save details</UiButton>
        </div>
      </form>
    </UiCard>

    <FundsResolveDialog :request="deciding" :action="decision" @close="deciding = null" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import FailedMessages from '@/components/admin/FailedMessages.vue'
import FundsFigures, { type FundsFigure } from '@/components/funds/FundsFigures.vue'
import FundsKindLabel from '@/components/funds/FundsKindLabel.vue'
import FundsRequestDetails from '@/components/funds/FundsRequestDetails.vue'
import FundsResolveDialog, { type FundsDecision } from '@/components/funds/FundsResolveDialog.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiField from '@/components/ui/UiField.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { showErrorToast, showToast } from '@/composables/useToast'
import { ROLE_TITLE } from '@/desk'
import { dateTime, money, statusLabel, type FundsRequest } from '@/funds'
import { useDeskStore } from '@/stores/desk'
import { useFundsDeskStore } from '@/stores/fundsDesk'
import { prepareTableHeaders } from '@/tableHeaders'
import { useViewport } from '@/viewport'

const desk = useFundsDeskStore()
useLoadErrorToast(computed(() => desk.error), () => desk.load())
const companies = useDeskStore()
const { mobile } = useViewport()
const route = useRoute()
const view = ref(route.query.view === 'failed' ? 'failed' : 'review')
const requestPage = ref(1)
const requestPerPage = ref(100)
const accountPage = ref(1)
const accountPerPage = ref(100)
const kind = ref('all')
const deciding = ref<FundsRequest | null>(null)
const decision = ref<FundsDecision>('approve')
const details = reactive<Record<string, string>>({})
const saving = ref(false)

const kindItems = [
  { title: 'Top-ups and withdrawals', value: 'all' },
  { title: 'Top-ups', value: 'deposit' },
  { title: 'Withdrawals', value: 'withdrawal' },
]

const views = computed(() => [
  { title: desk.pending.length ? `To review · ${desk.pending.length}` : 'To review', value: 'review' },
  { title: 'All requests', value: 'all' },
  { title: 'Accounts', value: 'accounts' },
  { title: 'Payment details', value: 'details' },
  ...(companies.world.failed.length || view.value === 'failed' ? [{ title: `Set aside · ${companies.world.failed.length}`, value: 'failed' }] : []),
])

const requests = computed(() => (desk.desk?.requests ?? [])
  .filter((request) => view.value !== 'review' || request.status === 'pending')
  .filter((request) => kind.value === 'all' || request.kind === kind.value))

const figures = computed((): FundsFigure[] => {
  const pending = desk.pending
  const deposits = pending.filter((request) => request.kind === 'deposit')
  const withdrawals = pending.filter((request) => request.kind === 'withdrawal')
  const accounts = desk.desk?.accounts ?? []
  const sum = (cents: number[]) => cents.reduce((total, value) => total + value, 0)
  return [
    { label: 'Top-ups to check', value: money(sum(deposits.map((request) => request.amountCents))), note: `${deposits.length} waiting`, icon: 'mdi-arrow-bottom-left', main: deposits.length > 0 },
    { label: 'Withdrawals to pay', value: money(sum(withdrawals.map((request) => request.amountCents))), note: `${withdrawals.length} held`, icon: 'mdi-arrow-top-right', main: withdrawals.length > 0 },
    { label: 'Partner balances', value: money(sum(accounts.filter((account) => account.role === 'partner').map((account) => account.balanceCents))), note: 'Not spent on leads yet', icon: 'mdi-store-outline' },
    { label: 'Affiliate balances', value: money(sum(accounts.filter((account) => account.role === 'buyer').map((account) => account.balanceCents))), note: 'Earned and not withdrawn', icon: 'mdi-account-cash-outline' },
  ]
})

const requestHeaders = prepareTableHeaders(
  [
    { title: 'Date', key: 'createdAt' },
    { title: 'Company', key: 'account', sortable: false },
    { title: 'Amount', key: 'amountCents' },
    { title: 'Details', key: 'details', sortable: false },
    { title: 'Status', key: 'status' },
  ],
  { createdAt: 100, account: 180, amountCents: 120, details: 190, status: 210 },
)

const accountHeaders = prepareTableHeaders(
  [
    { title: 'Company', key: 'email' },
    { title: 'Role', key: 'role' },
    { title: 'Balance', key: 'balanceCents', align: 'end' as const },
    { title: 'Top-ups in review', key: 'pendingDepositCents', align: 'end' as const },
    { title: 'Held for withdrawal', key: 'heldCents', align: 'end' as const },
  ],
  { email: 260, role: 110, balanceCents: 140, pendingDepositCents: 160, heldCents: 170 },
)

function roleTitle(role: string | undefined): string {
  return role === 'partner' || role === 'buyer' ? ROLE_TITLE[role] : ''
}

function walletBlocks(request: FundsRequest): boolean {
  return request.kind === 'withdrawal' && request.walletState !== null && request.walletState !== 'verified'
}

function decide(request: FundsRequest, action: FundsDecision): void {
  decision.value = action
  deciding.value = request
}

async function saveDetails(): Promise<void> {
  saving.value = true
  try {
    await desk.saveDetails({ ...details })
    showToast('Payment details saved')
  } catch (failure) {
    showErrorToast(failure instanceof Error ? failure.message : 'Details were not saved')
  } finally {
    saving.value = false
  }
}

watch(() => desk.desk?.methods, (methods) => {
  for (const method of methods ?? []) {
    details[method.id] = method.depositDetails ?? ''
  }
}, { immediate: true })

watch(() => route.query.view, (value) => {
  if (value === 'failed') view.value = 'failed'
})

onMounted(() => {
  void desk.load()
})
</script>

<style scoped>
.balances-page__muted {
  color: var(--lm-muted);
  font-size: 13px;
  white-space: nowrap;
}

.balances-page__account {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.balances-page__account strong {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
}

.balances-page__account small {
  color: var(--lm-muted);
  font-size: 12px;
}

.balances-page__amount {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.balances-page__role {
  text-transform: capitalize;
}

.balances-page__status {
  align-items: flex-start;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 8px 0;
}

.balances-page__cards {
  display: grid;
  gap: 12px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.balances-page__card {
  border: 1px solid var(--lm-lavender);
  border-radius: 14px;
  display: grid;
  gap: 10px;
  padding: 14px;
}

.balances-page__card header {
  align-items: flex-start;
  display: flex;
  gap: 12px;
  justify-content: space-between;
}

.balances-page__card .balances-page__sum {
  align-items: flex-end;
}

.balances-page__decide {
  display: inline-flex;
  gap: 6px;
}

.balances-page__sum {
  align-items: flex-start;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.balances-page :deep(.funds-details) {
  max-width: 200px;
}

.balances-page__kind-filter {
  min-width: 220px;
}

.balances-page__details {
  display: grid;
  gap: 14px;
  max-width: 640px;
}
</style>
