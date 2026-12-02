<template>
  <div class="dashboard">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Your spend, orders and lead quality at a glance.</p>
      </div>
      <div class="dashboard__actions">
        <PeriodPicker v-model="choice" :now="now" />
      </div>
    </div>

    <GettingStarted v-if="showStart" :steps="startSteps" @dismiss="dismissStart" />

    <UiBanner
      v-else-if="showCrmHint"
      tone="info"
      icon="mdi-lan-connect"
      title="Your leads are only in My leads"
      text="Connect your CRM and every lead you buy goes there right away. A CRM that reports deposits also approves CPA leads for you."
      dismissible
      @dismiss="dismissCrmHint"
    >
      <UiButton icon="mdi-lan-connect" @click="router.push('/integration')">Connect CRM</UiButton>
    </UiBanner>

    <UiBanner
      v-if="lowBalance"
      tone="warning"
      icon="mdi-wallet-outline"
      :title="lowBalance.title"
      :text="lowBalance.text"
    >
      <UiButton v-if="canTopUp" icon="mdi-plus" @click="router.push(fundsRoute('deposit'))">Add funds</UiButton>
    </UiBanner>

    <WalletHero v-if="canSeeWallet" :purchases="purchases" :orders="market.orders" :now="now" :loading="loading || walletLoading" />

    <DashboardSection
      title="Leads and spend"
      subtitle="Leads delivered to your orders and what you paid for them. The statuses you set do not change these numbers."
      icon="mdi-truck-delivery-outline"
    >
      <StatGrid :count="3">
        <StatCard
          icon="mdi-account-multiple-outline"
          label="Leads delivered"
          :value="current.leads.toLocaleString('en-US')"
          :note="period.versus"
          :trend="trend.map((item) => item.leads)"
          :loading="loading"
          to="/leads"
        >
          <template #delta><DeltaChip :current="current.leads" :previous="previous.leads" /></template>
        </StatCard>
        <StatCard
          icon="mdi-cash-minus"
          label="Spent"
          :value="dollars(current.spent)"
          :note="period.versus"
          :trend="trend.map((item) => item.spent)"
          :loading="loading"
          :to="canSeeWallet ? { path: '/transactions', query: { type: 'charge' } } : null"
        >
          <template #delta><DeltaChip :current="current.spent" :previous="previous.spent" good="none" :format="wholeDollars" /></template>
        </StatCard>
        <StatCard
          icon="mdi-tag-outline"
          label="Avg cost per lead"
          hint="What you paid for the period divided by the leads delivered"
          :value="dollars(current.averageCost)"
          :note="period.versus"
          :trend="trend.map((item) => item.averageCost)"
          :loading="loading"
          to="/reports"
        >
          <template #delta><DeltaChip :current="current.averageCost" :previous="previous.averageCost" good="down" :format="dollars" /></template>
        </StatCard>
      </StatGrid>

      <div class="dashboard__grid dashboard__grid--main">
        <UiCard title="Spend and leads" :subtitle="chartSubtitle">
          <template #actions>
            <ChartLegend :items="[{ label: 'Spent', color: '#5b45e8' }, { label: 'Leads', color: '#1fb58f', line: true }]" />
          </template>
          <UiSkeleton v-if="loading" height="270px" radius="12px" />
          <ComboChart
            v-else
            :labels="buckets.map((bucket) => bucket.label)"
            :ticks="buckets.map((bucket) => bucket.tick)"
            :bars="[{ label: 'Spent', color: '#5b45e8', values: trend.map((item) => item.spent) }]"
            :line="{ label: 'Leads', color: '#1fb58f', values: trend.map((item) => item.leads) }"
            :left-format="compactDollars"
            :tooltip="spendTooltip"
            :partial-last="partialLast"
          />
        </UiCard>
        <UiCard v-if="canSeeWallet" title="Wallet activity" subtitle="Charges and top-ups">
          <template #actions>
            <router-link class="dashboard__link" to="/transactions">All transactions <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <WalletActivity :transactions="wallet.transactions" :purchases="purchases" :now="now" :loading="walletLoading" />
        </UiCard>
      </div>

      <div class="dashboard__grid dashboard__grid--half">
        <UiCard title="Active orders" :subtitle="ordersSubtitle">
          <template #actions>
            <router-link class="dashboard__link" to="/orders">All orders <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <ActiveOrders :orders="market.orders" :now="now" :loading="loading" />
        </UiCard>
        <UiCard title="Top countries" subtitle="By spend for the period · open a country to see its leads">
          <template #actions>
            <router-link class="dashboard__link" to="/reports">Reports <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <TopGeos :purchases="inPeriod" :loading="loading" />
        </UiCard>
      </div>
    </DashboardSection>

    <DashboardSection
      title="Your lead statuses"
      subtitle="Approved and rejected come from the statuses you set on CPA leads, so CR changes every time you set one."
      icon="mdi-check-decagram-outline"
      tone="own"
    >
      <StatGrid :count="4">
        <StatCard
          icon="mdi-percent-outline"
          label="CR"
          hint="Approved ÷ CPA leads with a status or waiting for one. CPL leads are paid on delivery and are not counted."
          tone="success"
          :value="percent(current.approvalRate)"
          note="of all CPA leads"
          :trend="trend.map((item) => item.approvalRate)"
          :trend-color="SUCCESS_STRONG"
          :loading="loading"
          :to="{ path: '/reports', query: { preset: 'statuses' } }"
        >
          <template #delta><DeltaChip :current="current.approvalRate" :previous="previous.approvalRate" points /></template>
        </StatCard>
        <StatCard
          icon="mdi-check-circle-outline"
          label="Approved"
          tone="success"
          :value="current.approved.toLocaleString('en-US')"
          :note="period.versus"
          :trend="trend.map((item) => item.approved)"
          :trend-color="SUCCESS_STRONG"
          :loading="loading"
          :to="{ path: '/reports', query: { preset: 'statuses' } }"
        >
          <template #delta><DeltaChip :current="current.approved" :previous="previous.approved" /></template>
        </StatCard>
        <StatCard
          icon="mdi-close-circle-outline"
          label="Rejected"
          tone="danger"
          :value="current.rejected.toLocaleString('en-US')"
          :note="period.versus"
          :trend="trend.map((item) => item.rejected)"
          trend-color="#e0607e"
          :loading="loading"
          :to="{ path: '/reports', query: { preset: 'statuses' } }"
        >
          <template #delta><DeltaChip :current="current.rejected" :previous="previous.rejected" good="down" /></template>
        </StatCard>
        <StatCard
          icon="mdi-timer-sand"
          label="Waiting for status"
          tone="warning"
          :value="current.pending.toLocaleString('en-US')"
          :note="current.pending ? 'Set them in My leads' : 'Every CPA lead has a status'"
          :trend="trend.map((item) => item.pending)"
          trend-color="#d9a13b"
          :loading="loading"
          to="/leads"
        />
      </StatGrid>

      <div class="dashboard__grid">
        <UiCard title="CR by country" subtitle="Approved ÷ all CPA leads · open a country to see its leads">
          <template #actions>
            <router-link class="dashboard__link" :to="{ path: '/reports', query: { preset: 'statuses' } }">Reports <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <TopGeos :purchases="inPeriod" mode="status" :loading="loading" />
        </UiCard>
      </div>

      <div class="dashboard__grid">
        <UiCard title="Recent leads" subtitle="Latest deliveries and the status you set">
          <template #actions>
            <router-link class="dashboard__link" to="/leads">All leads <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <RecentLeads :purchases="purchases" :now="now" :loading="loading" />
        </UiCard>
      </div>
    </DashboardSection>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { usePeriodChoice } from '@/composables/usePeriod'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import ActiveOrders from '@/components/dashboard/ActiveOrders.vue'
import DashboardSection from '@/components/dashboard/DashboardSection.vue'
import GettingStarted, { type StartStep } from '@/components/dashboard/GettingStarted.vue'
import RecentLeads from '@/components/dashboard/RecentLeads.vue'
import TopGeos from '@/components/dashboard/TopGeos.vue'
import WalletActivity from '@/components/dashboard/WalletActivity.vue'
import WalletHero from '@/components/dashboard/WalletHero.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import type { TooltipRow } from '@/charts'
import { fundsRoute } from '@/funds'
import { compactDollars, dollars, wholeDollars } from '@/money'
import { openOrdersOf, reservedOf } from '@/orderBook'
import { SUCCESS_STRONG } from '@/palette'
import { between, bucketsOf, choicePeriodOf, DAY, percent, purchasesOf, startOfDay, totalsOf } from '@/purchases'
import { useCrmConnectionStore } from '@/stores/crmConnections'
import { useFundsStore } from '@/stores/funds'
import { useLeadStore } from '@/stores/leads'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useWalletStore } from '@/stores/wallet'

const START_HIDDEN_KEY = 'rider:start-hidden'
const CRM_HINT_KEY = 'rider:crm-hint-hidden'

const router = useRouter()
const leadStore = useLeadStore()
const market = useMarketStore()
const wallet = useWalletStore()
const session = useSessionStore()
const crm = useCrmConnectionStore()
const funds = useFundsStore()

const canSeeWallet = computed(() => session.can('wallet.view') && !session.isTeamScoped)
const canTopUp = computed(() => canSeeWallet.value && session.can('wallet.manage'))
const choice = usePeriodChoice()
const now = ref(Date.now())
const ready = ref(leadStore.leads.length > 0)
const walletReady = ref(wallet.transactions.length > 0)
const startHidden = ref(readFlag(START_HIDDEN_KEY))
const crmHintHidden = ref(readFlag(CRM_HINT_KEY))
let clock: ReturnType<typeof setInterval> | undefined

const loading = computed(() => !ready.value)
const walletLoading = computed(() => !walletReady.value)
const purchases = computed(() => purchasesOf(leadStore.counted, market.orders, market.presets))
const period = computed(() => choicePeriodOf(choice.value, now.value))
const inPeriod = computed(() => between(purchases.value, period.value.from, period.value.to))
const current = computed(() => totalsOf(inPeriod.value))
const previous = computed(() => totalsOf(between(purchases.value, period.value.previousFrom, period.value.previousTo)))
const buckets = computed(() => bucketsOf(period.value))
const trend = computed(() => buckets.value.map((bucket) => totalsOf(between(inPeriod.value, bucket.from, bucket.to))))
const partialLast = computed(() => (buckets.value.at(-1)?.to ?? 0) > now.value)
const chartSubtitle = computed(() => loading.value ? `${period.value.title}, ${period.value.unit === 'hour' ? 'by hour' : 'by day'}` : `${period.value.title}, ${period.value.unit === 'hour' ? 'by hour' : 'by day'} · ${dollars(current.value.spent)} for ${current.value.leads.toLocaleString('en-US')} leads${partialLast.value ? ` · ${period.value.unit === 'hour' ? 'this hour' : 'today'} is still filling up` : ''}`)
const ordersSubtitle = computed(() => {
  const running = openOrdersOf(market.orders).filter((order) => order.status === 'in_progress').length
  const paused = openOrdersOf(market.orders).filter((order) => order.status === 'paused').length
  return `${running} running${paused ? `, ${paused} paused` : ''} · ${wholeDollars(reservedOf(market.orders))} still to spend`
})
const problem = computed(() => leadStore.error || market.error || wallet.error)

const balance = computed(() => (session.payload?.user?.balanceCents ?? 0) / 100)

const lowBalance = computed(() => {
  if (!canSeeWallet.value || loading.value) return null
  const today = startOfDay(now.value)
  const daily = totalsOf(between(purchases.value, today - 6 * DAY, now.value + 1)).spent / 7
  const reserved = reservedOf(market.orders)
  if (reserved > balance.value) {
    return {
      title: 'Your open orders need more than your balance',
      text: `Open orders still expect ${wholeDollars(reserved)} of leads and your balance is ${dollars(balance.value)}. Each lead is paid when it arrives, so leads stop coming once the balance cannot pay for the next one.`,
    }
  }
  if (daily > 0 && balance.value / daily < 2) {
    return {
      title: `Your balance covers about ${(balance.value / daily).toFixed(1)} days of spend`,
      text: `You spend about ${wholeDollars(daily)} a day. Each lead is paid when it arrives, so top up before the balance runs out.`,
    }
  }
  return null
})

const startSteps = computed((): StartStep[] => {
  const credited = wallet.transactions.some((transaction) => transaction.direction === 'credit' && ['deposit', 'adjustment'].includes(transaction.kind))
  const decided = purchases.value.some((purchase) => purchase.outcome === 'approved' || purchase.outcome === 'rejected')
  const cpa = purchases.value.some((purchase) => purchase.model === 'cpa')
  return [
    {
      key: 'funds',
      title: 'Add funds',
      text: 'Top up your balance. Leads are charged from it as they arrive.',
      doneText: `Balance ${dollars(balance.value)}`,
      action: 'Add funds',
      icon: 'mdi-plus',
      to: fundsRoute('deposit'),
      done: credited || balance.value > 0,
    },
    {
      key: 'crm',
      title: 'Connect your CRM',
      text: 'Bought leads go straight to your CRM, statuses come back.',
      doneText: `${crm.connections.length} ${crm.connections.length === 1 ? 'connection' : 'connections'} set up`,
      action: 'Connect CRM',
      icon: 'mdi-lan-connect',
      to: '/integration',
      done: crm.connections.length > 0,
    },
    {
      key: 'leads',
      title: 'Buy your first leads',
      text: 'Pick leads in stock or create an order for fresh ones.',
      doneText: `${market.orders.length.toLocaleString('en-US')} orders so far`,
      action: 'Buy leads',
      icon: 'mdi-cart-outline',
      to: '/stock',
      done: market.orders.length > 0 || purchases.value.length > 0,
    },
    {
      key: 'statuses',
      title: 'Set lead statuses',
      text: 'Mark CPA leads approved or rejected so your CR is counted.',
      doneText: cpa ? 'Your CR is counted' : 'Only needed for CPA leads',
      action: 'Open My leads',
      icon: 'mdi-check-decagram-outline',
      to: '/leads',
      done: decided || (purchases.value.length > 0 && !cpa),
    },
  ]
})

const canStart = computed(() => session.payload?.user?.role === 'partner' && canSeeWallet.value && session.can('orders.manage'))
const isNewAccount = computed(() => purchases.value.length === 0 && market.orders.length === 0)
const showStart = computed(() => canStart.value && isNewAccount.value && !startHidden.value && !loading.value && crm.loaded && startSteps.value.some((step) => !step.done))
const showCrmHint = computed(() => canStart.value && !isNewAccount.value && !crmHintHidden.value && !loading.value && crm.loaded && crm.connections.length === 0)

function readFlag(key: string): boolean {
  try {
    return localStorage.getItem(key) === '1'
  } catch {
    return false
  }
}

function keepFlag(key: string): void {
  try {
    localStorage.setItem(key, '1')
  } catch {
    return
  }
}

function dismissStart(): void {
  startHidden.value = true
  keepFlag(START_HIDDEN_KEY)
}

function dismissCrmHint(): void {
  crmHintHidden.value = true
  keepFlag(CRM_HINT_KEY)
}

function spendTooltip(index: number): TooltipRow[] {
  const item = trend.value[index]
  if (!item) return []
  return [
    { label: 'Spent', value: dollars(item.spent), color: '#5b45e8' },
    { label: 'Leads', value: item.leads.toLocaleString('en-US'), color: '#1fb58f' },
    { label: 'Avg cost', value: dollars(item.averageCost) },
  ]
}

async function refresh(): Promise<void> {
  now.value = Date.now()
  const walletLoad = canSeeWallet.value ? wallet.load().finally(() => { walletReady.value = true }) : Promise.resolve()
  const crmLoad = canStart.value ? crm.load() : Promise.resolve()
  const fundsLoad = canSeeWallet.value ? funds.load() : Promise.resolve()
  await Promise.all([leadStore.load(), market.loadOrders(), walletLoad, crmLoad, fundsLoad])
  ready.value = true
}

useLoadErrorToast(problem, () => { void refresh() })

onMounted(() => {
  void refresh()
  clock = setInterval(() => {
    now.value = Date.now()
  }, 60_000)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.page-head h1,
.page-head p {
  margin-bottom: 0;
  margin-top: 0;
}

.page-head p {
  margin-top: 3px;
}

.dashboard__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.dashboard > .getting-started,
.dashboard > .ui-banner {
  margin-bottom: 16px;
}

.dashboard__grid {
  display: grid;
  gap: 16px;
  margin-top: 16px;
}

.dashboard__grid--main {
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
}

.dashboard__grid--half {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.dashboard__link {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 13px;
  font-weight: 600;
  gap: 2px;
  text-decoration: none;
  white-space: nowrap;
}

.dashboard__link:hover {
  text-decoration: underline;
}

.dashboard__outcomes {
  align-items: center;
  display: flex;
  gap: 22px;
  min-height: 270px;
}

.dashboard__outcome-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
}

.dashboard__outcome {
  align-items: center;
  border-radius: 10px;
  color: inherit;
  column-gap: 8px;
  display: grid;
  font-size: 13px;
  grid-template-columns: 10px 1fr auto;
  margin: -6px -8px;
  padding: 6px 8px;
  text-decoration: none;
}

.dashboard__outcome:hover {
  background: #f6f4ff;
}

.dashboard__outcome i {
  border-radius: 3px;
  height: 10px;
  width: 10px;
}

.dashboard__outcome b {
  font-variant-numeric: tabular-nums;
}

.dashboard__outcome small {
  color: var(--lm-muted);
  font-size: 12px;
  grid-column: 2 / 4;
}

.dashboard__muted {
  color: var(--lm-muted);
  font-weight: 400;
}

@media (max-width: 1100px) {
  .dashboard__grid--main,
  .dashboard__grid--half {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 767px) {
  .dashboard__outcomes {
    flex-direction: column;
  }
}
</style>
