<template>
  <div class="approvals">
    <div class="page-head">
      <div>
        <h1>Approvals</h1>
        <p>Decisions waiting for a manager: caps, payout wallets and company checks.</p>
      </div>
      <UiButton variant="outline" icon="mdi-tag-multiple-outline" to="/offers">All offers</UiButton>
    </div>
    <AdminPreviewBanner v-if="tab !== 'caps'" />

    <UiSegmented v-model="tab" :items="tabItems" variant="tabs" class="approvals__tabs" />

    <template v-if="tab === 'caps'">
      <v-alert v-if="approvals.error" type="error" variant="tonal" class="mb-4">{{ approvals.error }}</v-alert>
      <StatGrid :count="5" :min="mobile ? 150 : 0" class="approvals__figures">
        <StatCard icon="mdi-timer-sand" label="Waiting now" :value="String(summary.waiting)" :note="summary.waiting === 1 ? 'cap request' : 'cap requests'" tone="warning" />
        <StatCard icon="mdi-shield-alert-outline" label="Average risk" :value="averageRisk" :note="summary.highRisk ? `${summary.highRisk} high` : 'none high'" :tone="summary.highRisk ? 'danger' : 'success'" hint="Mean of the risk scores of requests waiting now." />
        <StatCard icon="mdi-check-circle-outline" label="Approved this week" :value="String(summary.approvedThisWeek)" tone="success" />
        <StatCard icon="mdi-close-circle-outline" label="Rejected this week" :value="String(summary.rejectedThisWeek)" tone="danger" />
        <StatCard icon="mdi-clock-alert-outline" label="Oldest waiting" :value="oldestWaiting" note="since the request" tone="info" />
      </StatGrid>

      <div v-if="caps.length" class="approvals__bar">
        <p>Risk is a hint, not a verdict: you can approve any request.</p>
        <div class="approvals__sort">
          <span>Sort by</span>
          <UiSegmented v-model="sort" :items="sortItems" />
        </div>
      </div>
      <div v-if="caps.length" class="approvals__list">
        <CapRequestCard
          v-for="item in sortedCaps"
          :key="item.id"
          :request="item"
          :now="now"
          :busy="approvals.acting === item.id"
          @approve="decide($event, false)"
          @reject="decide($event, true)"
          @explain="explaining = $event"
        />
      </div>
      <UiEmpty
        v-else-if="!approvals.loading"
        icon="mdi-check-all"
        title="Nothing waiting"
        text="Every cap request has a decision. New ones show up here as affiliates ask for them."
      >
        <UiButton variant="outline" icon="mdi-history" @click="tab = 'decided'">See decided</UiButton>
      </UiEmpty>
    </template>

    <template v-else-if="tab === 'wallets'">
      <StatGrid :count="4" :min="mobile ? 150 : 0" class="approvals__figures">
        <StatCard icon="mdi-wallet-outline" label="Waiting now" :value="String(wallets.length)" :note="wallets.length === 1 ? 'new payout wallet' : 'new payout wallets'" tone="warning" />
        <StatCard icon="mdi-content-duplicate" label="Used by others" :value="String(sharedCount)" note="address on another company" :tone="sharedCount ? 'danger' : 'success'" />
        <StatCard icon="mdi-check-circle-outline" label="Verified this week" :value="String(walletWeek.verified)" tone="success" />
        <StatCard icon="mdi-clock-alert-outline" label="Oldest waiting" :value="oldest(wallets.map((item) => now - item.addedAt))" note="since it was added" tone="info" />
      </StatGrid>
      <UiBanner class="approvals__banner" tone="info" icon="mdi-shield-check-outline" title="Withdrawals to verified wallets need no approval" text="Only a new payout wallet waits for a manager. Once verified, the company withdraws to it freely." />
      <div v-if="wallets.length" class="approvals__list">
        <WalletRequestCard v-for="row in wallets" :key="row.id" :row="row" :now="now" @approve="walletActions.approve" @reject="walletActions.startReject" @open="openWallet" />
      </div>
      <UiEmpty v-else icon="mdi-check-all" title="No wallets waiting" text="Every payout wallet is verified. New addresses added by companies appear here.">
        <UiButton variant="outline" icon="mdi-wallet-outline" to="/wallets">All wallets</UiButton>
      </UiEmpty>
    </template>

    <template v-else-if="tab === 'checks'">
      <StatGrid :count="4" :min="mobile ? 150 : 0" class="approvals__figures">
        <StatCard icon="mdi-link-variant" label="Open checks" :value="String(openChecks.length)" :note="openChecks.length === 1 ? 'pair of companies' : 'pairs of companies'" tone="warning" />
        <StatCard icon="mdi-account-cancel-outline" label="Linked to blocked" :value="String(openChecks.filter((item) => item.blocked).length)" note="a blocked company" :tone="openChecks.some((item) => item.blocked) ? 'danger' : 'success'" />
        <StatCard icon="mdi-new-box" label="New companies" :value="String(openChecks.filter((item) => item.fresh).length)" note="less than 2 weeks" tone="info" />
        <StatCard icon="mdi-check-circle-outline" label="Checked" :value="String(pairs.length - openChecks.length)" :note="`of ${pairs.length}`" tone="success" @click="tab = 'decided'" />
      </StatGrid>
      <UiBanner class="approvals__banner" tone="info" icon="mdi-information-outline" title="A signal, never an automatic block" text="Shared wallets, IPs, Telegram or email domains can be a coincidence. Open both cards, then mark the pair as checked or leave a note." />
      <div v-if="openChecks.length" class="approvals__list">
        <CheckCard v-for="pair in openChecks" :key="pair.key" :pair="pair" @check="checking = $event" @note="noteFor = $event" />
      </div>
      <UiEmpty v-else icon="mdi-check-all" :title="pairs.length ? 'Every overlap is checked' : 'No overlaps'" :text="pairs.length ? 'Checked pairs stay in Decided and on the company cards.' : 'No companies share a wallet, IP, Telegram or email domain.'">
        <UiButton v-if="pairs.length" variant="outline" icon="mdi-history" @click="tab = 'decided'">See decided</UiButton>
      </UiEmpty>
    </template>

    <template v-else>
      <DecidedList :items="decided" @undo="decisions.undo" />
    </template>

    <CapDecisionDialog
      :request="capActions.deciding.value?.request ?? null"
      :reject="capActions.deciding.value?.reject ?? false"
      :busy="!!capActions.deciding.value && approvals.acting === capActions.deciding.value.request.id"
      @close="capActions.deciding.value = null"
      @approve="capActions.approve"
      @decline="capActions.decline"
    />
    <WalletRejectDialog />
    <RiskBreakdown :request="explaining" @close="explaining = null" />
    <ReasonDialog
      :open="checking !== null"
      title="Mark as checked"
      icon="mdi-check-circle-outline"
      tone="info"
      :hint="checking ? `${checking.left.name} ↔ ${checking.right.name}` : ''"
      reason-label="What did you find?"
      placeholder="For example: same office, confirmed on a call"
      submit-label="Mark as checked"
      @close="checking = null"
      @submit="saveCheck"
    />
    <ReasonDialog
      :open="noteFor !== null"
      title="Add a note"
      icon="mdi-note-plus-outline"
      tone="info"
      :hint="noteFor ? `${noteFor.left.name} ↔ ${noteFor.right.name}` : ''"
      reason-label="Note"
      placeholder="For example: same office, confirmed on a call"
      submit-label="Save note"
      submit-icon="mdi-content-save-outline"
      @close="noteFor = null"
      @submit="saveNote"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { DAY, pendingApprovals } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import CapDecisionDialog from '@/components/admin/approvals/CapDecisionDialog.vue'
import CapRequestCard from '@/components/admin/approvals/CapRequestCard.vue'
import CheckCard from '@/components/admin/approvals/CheckCard.vue'
import DecidedList from '@/components/admin/approvals/DecidedList.vue'
import RiskBreakdown from '@/components/admin/approvals/RiskBreakdown.vue'
import WalletRequestCard from '@/components/admin/approvals/WalletRequestCard.vue'
import {
  checkPairs,
  decidedItems,
  isApprovalTab,
  sortCaps,
  type ApprovalTab,
  type CapApprovalItem,
  type CapSort,
  type CheckPair,
} from '@/components/admin/approvals/approvalsModel'
import { useCapActions } from '@/components/admin/approvals/useCapActions'
import { useDecisions } from '@/components/admin/approvals/useDecisions'
import { useWalletActions } from '@/components/admin/wallets/useWalletActions'
import WalletRejectDialog from '@/components/admin/wallets/WalletRejectDialog.vue'
import { walletRows, waitText } from '@/components/admin/wallets/walletModel'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { showToast } from '@/composables/useToast'
import { replacePageQuery } from '@/pageQuery'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useApprovalsStore } from '@/stores/approvals'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const approvals = useApprovalsStore()
const { mobile } = useViewport()
const capActions = useCapActions()
const walletActions = useWalletActions()
const decisions = useDecisions()

const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const tab = ref<ApprovalTab>(isApprovalTab(route.query.tab) ? route.query.tab : 'caps')
const sort = ref<CapSort>('risk')
const noteFor = ref<CheckPair | null>(null)
const checking = ref<CheckPair | null>(null)
const explaining = ref<CapApprovalItem | null>(null)

const sortItems = [
  { title: 'Highest risk', value: 'risk' },
  { title: 'Waiting longest', value: 'waiting' },
]

const waiting = computed(() => pendingApprovals(demo.world))
const caps = computed(() => approvals.caps)
const summary = computed(() => approvals.summary)
const sortedCaps = computed(() => sortCaps(caps.value, sort.value))
const wallets = computed(() => {
  const ids = new Set(waiting.value.wallets.map((item) => item.wallet.id))
  return walletRows(demo.world).filter((row) => ids.has(row.id)).sort((left, right) => left.addedAt - right.addedAt || left.id.localeCompare(right.id))
})
const pairs = computed(() => checkPairs(demo.world, now.value))
const openChecks = computed(() => pairs.value.filter((item) => item.check === null))
const decided = computed(() => decidedItems(demo.world))
const walletWeek = computed(() => ({
  verified: walletRows(demo.world).filter((row) => row.state === 'verified' && row.direction === 'out' && row.addedAt > now.value - 7 * DAY).length,
}))
const sharedCount = computed(() => wallets.value.filter((row) => row.sharedWith.length > 0).length)
const averageRisk = computed(() => (summary.value.averageRisk === null ? '—' : `${summary.value.averageRisk}%`))
const oldestWaiting = computed(() => (summary.value.oldestWaitingMs === null ? '—' : waitText(summary.value.oldestWaitingMs)))

const tabItems = computed(() => [
  { title: `${mobile.value ? 'Caps' : 'Cap requests'} ${mobile.value ? '' : '· '}${summary.value.waiting}`, value: 'caps' },
  { title: `${mobile.value ? 'Wallets' : 'New payout wallets'} ${mobile.value ? '' : '· '}${waiting.value.wallets.length}`, value: 'wallets' },
  { title: `Checks ${mobile.value ? '' : '· '}${waiting.value.checks.length}`, value: 'checks' },
  { title: mobile.value ? 'Done' : 'Decided', value: 'decided' },
])

function oldest(waits: number[]): string {
  return waits.length ? waitText(Math.max(...waits)) : '—'
}

function decide(request: CapApprovalItem, reject: boolean): void {
  capActions.deciding.value = { request, reject }
}

function openWallet(row: { id: string }): void {
  void router.push(`/wallets?wallet=${row.id}`)
}

function saveCheck(text: string): void {
  const pair = checking.value
  checking.value = null
  if (pair) decisions.markChecked(pair, text)
}

function saveNote(text: string): void {
  const pair = noteFor.value
  noteFor.value = null
  if (!pair) return
  demo.addAgreement(pair.left.id, `${pair.right.name}: ${text}`)
  showToast('Note saved on the company card')
}

watch(tab, (value) => {
  replacePageQuery(router, route, value === 'caps' ? {} : { tab: value })
})

watch(() => route.query.tab, (value) => {
  const next = isApprovalTab(value) ? value : 'caps'
  if (route.path === '/approvals' && next !== tab.value) tab.value = next
})

onMounted(() => {
  void approvals.loadCaps()
  clock = setInterval(() => {
    now.value = Date.now()
    approvals.refreshWaiting(now.value)
  }, 30_000)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.approvals__tabs {
  margin-bottom: 8px;
}

.approvals__figures {
  margin-bottom: 16px;
}

@media (max-width: 600px) {
  .approvals__tabs :deep(.ui-segmented__item) {
    padding: 0 10px;
  }
}

.approvals__banner {
  margin-bottom: 16px;
}

.approvals__bar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  justify-content: space-between;
  margin-bottom: 12px;
}

.approvals__bar p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.approvals__sort {
  align-items: center;
  display: flex;
  gap: 10px;
}

.approvals__sort span {
  color: var(--lm-muted);
  font-size: 13px;
}

.approvals__list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
</style>
