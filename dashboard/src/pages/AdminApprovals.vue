<template>
  <div class="approvals">
    <div class="page-head">
      <div>
        <h1>Approvals</h1>
        <p>Decisions waiting for a manager: caps, payout wallets and company checks.</p>
      </div>
    </div>
    <AdminPreviewBanner />

    <UiSegmented v-model="tab" :items="tabItems" variant="tabs" class="approvals__tabs" />

    <template v-if="tab === 'caps'">
      <StatGrid :count="5" :min="mobile ? 150 : 0" class="approvals__figures">
        <StatCard icon="mdi-timer-sand" label="Waiting now" :value="String(caps.length)" :note="caps.length === 1 ? 'cap request' : 'cap requests'" tone="warning" />
        <StatCard icon="mdi-shield-alert-outline" label="Average risk" :value="averageRisk" :note="highRisk ? `${highRisk} high` : 'none high'" :tone="highRisk ? 'danger' : 'success'" hint="Mean of the risk scores of requests waiting now." />
        <StatCard icon="mdi-check-circle-outline" label="Approved this week" :value="String(week.approved)" tone="success" />
        <StatCard icon="mdi-close-circle-outline" label="Rejected this week" :value="String(week.rejected)" tone="danger" />
        <StatCard icon="mdi-clock-alert-outline" label="Oldest waiting" :value="oldest(caps.map((item) => item.waitingMs))" note="since the request" tone="info" />
      </StatGrid>

      <div v-if="caps.length" class="approvals__bar">
        <p>Risk is a hint, not a verdict: you can approve any request.</p>
        <div class="approvals__sort">
          <span>Sort by</span>
          <UiSegmented v-model="sort" :items="sortItems" />
        </div>
      </div>
      <div v-if="caps.length" class="approvals__list">
        <CapRequestCard v-for="item in sortedCaps" :key="item.cap.id" :request="item" :now="now" @approve="decide($event, false)" @reject="decide($event, true)" />
      </div>
      <UiEmpty v-else icon="mdi-check-all" title="Nothing waiting" text="Every cap request has a decision. New ones show up here as affiliates ask for them." />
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
        <WalletRequestCard v-for="row in wallets" :key="row.id" :row="row" :now="now" @approve="walletActions.approve" @reject="walletActions.startReject" />
      </div>
      <UiEmpty v-else icon="mdi-check-all" title="Nothing waiting" text="No payout wallets to verify. New addresses added by companies appear here." />
    </template>

    <template v-else>
      <StatGrid :count="4" :min="mobile ? 150 : 0" class="approvals__figures">
        <StatCard icon="mdi-link-variant" label="Open checks" :value="String(openChecks.length)" :note="openChecks.length === 1 ? 'pair of companies' : 'pairs of companies'" tone="warning" />
        <StatCard icon="mdi-account-cancel-outline" label="Linked to blocked" :value="String(openChecks.filter((item) => item.blocked).length)" note="a blocked company" :tone="openChecks.some((item) => item.blocked) ? 'danger' : 'success'" />
        <StatCard icon="mdi-new-box" label="New companies" :value="String(openChecks.filter((item) => item.fresh).length)" note="less than 2 weeks" tone="info" />
        <StatCard icon="mdi-check-circle-outline" label="Checked" :value="String(pairs.length - openChecks.length)" :note="`of ${pairs.length}`" tone="success" />
      </StatGrid>
      <UiBanner class="approvals__banner" tone="info" icon="mdi-information-outline" title="A signal, never an automatic block" text="Shared wallets, IPs, Telegram or email domains can be a coincidence. Open both cards, then mark the pair as checked or leave a note." />
      <div v-if="pairs.length" class="approvals__list">
        <CheckCard v-for="pair in pairs" :key="pair.key" :pair="pair" @check="toggleChecked" @note="noteFor = $event" />
      </div>
      <UiEmpty v-else icon="mdi-check-all" title="Nothing waiting" text="No companies share a wallet, IP, Telegram or email domain." />
    </template>

    <CapDecisionDialog
      :request="capActions.deciding.value?.request ?? null"
      :reject="capActions.deciding.value?.reject ?? false"
      @close="capActions.deciding.value = null"
      @approve="capActions.approve"
      @decline="capActions.decline"
    />
    <WalletRejectDialog />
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
import { DAY } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import CapDecisionDialog from '@/components/admin/approvals/CapDecisionDialog.vue'
import CapRequestCard from '@/components/admin/approvals/CapRequestCard.vue'
import CheckCard from '@/components/admin/approvals/CheckCard.vue'
import WalletRequestCard from '@/components/admin/approvals/WalletRequestCard.vue'
import {
  capRequests,
  checkPairs,
  checkedPairs,
  isApprovalTab,
  sortCaps,
  weekStats,
  type ApprovalTab,
  type CapRequest,
  type CapSort,
  type CheckPair,
} from '@/components/admin/approvals/approvalsModel'
import { useCapActions } from '@/components/admin/approvals/useCapActions'
import { useWalletActions } from '@/components/admin/wallets/useWalletActions'
import WalletRejectDialog from '@/components/admin/wallets/WalletRejectDialog.vue'
import { accountTarget, walletRows, waitText } from '@/components/admin/wallets/walletModel'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { showToast } from '@/composables/useToast'
import { replacePageQuery } from '@/pageQuery'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const session = useSessionStore()
const { mobile } = useViewport()
const capActions = useCapActions()
const walletActions = useWalletActions()

const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const tab = ref<ApprovalTab>(isApprovalTab(route.query.tab) ? route.query.tab : 'caps')
const sort = ref<CapSort>('risk')
const noteFor = ref<CheckPair | null>(null)

const sortItems = [
  { title: 'Highest risk', value: 'risk' },
  { title: 'Waiting longest', value: 'waiting' },
]

const caps = computed(() => capRequests(demo.world, now.value))
const sortedCaps = computed(() => sortCaps(caps.value, sort.value))
const wallets = computed(() => walletRows(demo.world).filter((row) => row.direction === 'out' && row.state === 'pending').sort((left, right) => left.addedAt - right.addedAt))
const pairs = computed(() => checkPairs(demo.world, now.value))
const openChecks = computed(() => pairs.value.filter((item) => !item.checked))
const week = computed(() => weekStats(demo.world, now.value))
const walletWeek = computed(() => ({
  verified: walletRows(demo.world).filter((row) => row.state === 'verified' && row.direction === 'out' && row.addedAt > now.value - 7 * DAY).length,
}))
const sharedCount = computed(() => wallets.value.filter((row) => row.sharedWith.length > 0).length)
const highRisk = computed(() => caps.value.filter((item) => item.risk.level === 'high').length)
const averageRisk = computed(() => (caps.value.length ? `${Math.round(caps.value.reduce((sum, item) => sum + item.risk.score, 0) / caps.value.length)}%` : '—'))

const tabItems = computed(() => [
  { title: `${mobile.value ? 'Caps' : 'Cap requests'} · ${caps.value.length}`, value: 'caps' },
  { title: `${mobile.value ? 'Wallets' : 'New payout wallets'} · ${wallets.value.length}`, value: 'wallets' },
  { title: `Checks · ${openChecks.value.length}`, value: 'checks' },
])

function oldest(waits: number[]): string {
  return waits.length ? waitText(Math.max(...waits)) : '—'
}

function decide(request: CapRequest, reject: boolean): void {
  capActions.deciding.value = { request, reject }
}

function toggleChecked(pair: CheckPair): void {
  const text = `${pair.left.name} ↔ ${pair.right.name}`
  if (checkedPairs.has(pair.key)) {
    checkedPairs.delete(pair.key)
    demo.log('security', `Reopened the check: ${text}`, accountTarget(pair.left))
    return
  }
  checkedPairs.add(pair.key)
  demo.log('security', `Marked as checked: ${text}`, accountTarget(pair.left))
  showToast(`${text} marked as checked`)
}

function saveNote(text: string): void {
  const pair = noteFor.value
  noteFor.value = null
  if (!pair) return
  const by = session.payload?.user?.email ?? 'admin'
  pair.left.agreements.unshift({ id: crypto.randomUUID(), at: Date.now(), by, text: `${pair.right.name}: ${text}` })
  demo.log('security', `Added a note about ${pair.left.name} ↔ ${pair.right.name}: ${text}`, accountTarget(pair.left))
  showToast('Note saved')
}

watch(tab, (value) => {
  replacePageQuery(router, route, value === 'caps' ? {} : { tab: value })
})

watch(() => route.query.tab, (value) => {
  const next = isApprovalTab(value) ? value : 'caps'
  if (route.path === '/approvals' && next !== tab.value) tab.value = next
})

onMounted(() => {
  clock = setInterval(() => {
    now.value = Date.now()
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
