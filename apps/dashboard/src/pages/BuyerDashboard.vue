<template>
  <div class="dashboard">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Your leads, payouts and partner decisions at a glance.</p>
      </div>
      <div class="dashboard__actions">
        <PeriodPicker v-model="choice" :now="now" />
      </div>
    </div>

    <GettingStarted v-if="showStart" :steps="startSteps" first-title="Start earning on your leads" @dismiss="dismissStart" />

    <UiBanner
      v-else-if="openDemands.length && !loading"
      tone="info"
      icon="mdi-layers-outline"
      :title="`${openDemands.length} ${openDemands.length === 1 ? 'demand is' : 'demands are'} open right now`"
      text="Partners are waiting for leads. Accept a demand and the leads you send for it are sold to that partner."
    >
      <UiButton icon="mdi-layers-outline" @click="router.push('/demands')">Open Demands</UiButton>
    </UiBanner>

    <WalletHero
      v-if="canSeeWallet"
      buyer
      :now="now"
      :waiting-cents="allTime.waitingCents"
      :waiting-count="allTime.waiting"
      :loading="loading || walletLoading"
    />

    <DashboardSection
      title="Leads and payouts"
      subtitle="Leads you sent and what was paid for them. A CPL lead is paid on delivery, a CPA lead when the partner approves it."
      icon="mdi-send-outline"
    >
      <StatGrid :count="3">
        <StatCard
          icon="mdi-send-outline"
          label="Leads sent"
          :value="current.leads.toLocaleString('en-US')"
          :note="period.versus"
          :trend="trend.map((item) => item.leads)"
          :loading="loading"
          to="/leads"
        >
          <template #delta><DeltaChip :current="current.leads" :previous="previous.leads" /></template>
        </StatCard>
        <StatCard
          icon="mdi-handshake-outline"
          label="Sold to partners"
          hint="Leads matched to a partner order. Test leads are not counted."
          tone="info"
          :value="current.sold.toLocaleString('en-US')"
          :note="`${percent(current.soldRate)} of your leads`"
          :trend="trend.map((item) => item.sold)"
          trend-color="#345caa"
          :loading="loading"
          to="/performance"
        >
          <template #delta><DeltaChip :current="current.sold" :previous="previous.sold" /></template>
        </StatCard>
        <StatCard
          icon="mdi-cash-check"
          label="Paid to you"
          hint="Payouts credited to your balance in the period, whenever the leads were sent"
          tone="success"
          :value="dollars(paidNow)"
          :note="period.versus"
          :trend="trend.map((item) => item.paid)"
          :trend-color="SUCCESS_STRONG"
          :loading="loading || walletLoading"
          :to="canSeeWallet ? { path: '/transactions', query: { type: 'payout' } } : null"
        >
          <template #delta><DeltaChip :current="paidNow" :previous="paidBefore" :format="wholeDollars" /></template>
        </StatCard>
      </StatGrid>

      <div class="dashboard__grid dashboard__grid--main">
        <UiCard title="Payouts and leads" :subtitle="chartSubtitle">
          <template #actions>
            <ChartLegend :items="[{ label: 'Paid', color: SUCCESS_STRONG }, { label: 'Leads sent', color: '#5b45e8', line: true }]" />
          </template>
          <UiSkeleton v-if="loading" height="270px" radius="12px" />
          <ComboChart
            v-else
            :labels="buckets.map((bucket) => bucket.label)"
            :ticks="buckets.map((bucket) => bucket.tick)"
            :bars="[{ label: 'Paid', color: SUCCESS_STRONG, values: trend.map((item) => item.paid) }]"
            :line="{ label: 'Leads sent', color: '#5b45e8', values: trend.map((item) => item.leads) }"
            :left-format="compactDollars"
            :tooltip="chartTooltip"
            :partial-last="partialLast"
          />
        </UiCard>
        <UiCard v-if="canSeeWallet" title="Wallet activity" subtitle="Payouts and withdrawals">
          <template #actions>
            <router-link class="dashboard__link" to="/transactions">All transactions <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <WalletActivity :transactions="wallet.transactions" :leads="leadStore.counted" :now="now" :loading="walletLoading" />
        </UiCard>
      </div>

      <div class="dashboard__grid dashboard__grid--half">
        <UiCard title="Open demands" :subtitle="openDemands.length ? 'What partners want right now' : 'Nothing open right now'">
          <template #actions>
            <router-link class="dashboard__link" to="/demands">All demands <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <template v-if="loading">
            <div v-for="index in 4" :key="index" class="buyer-demands__row">
              <UiSkeleton width="60%" />
              <UiSkeleton width="80px" />
            </div>
          </template>
          <UiEmpty
            v-else-if="openDemands.length === 0"
            icon="mdi-layers-outline"
            title="No open demands"
            text="When a partner asks for leads, the demand shows up here. Leads without a demand wait in stock."
            compact
            plain
          />
          <template v-else>
          <router-link v-for="demand in openDemands.slice(0, 5)" :key="demand.key" class="buyer-demands__row" to="/demands">
            <span class="buyer-demands__what">
              <span class="buyer-demands__vertical" :style="{ color: verticalColor(demand.vertical) }"><v-icon :icon="verticalIcon(demand.vertical)" size="16" /></span>
              <CountryPick :code="demand.geo" class="buyer-demands__geo" />
              <span class="buyer-demands__dot">·</span>
              <TrafficSourceLabel :source="demand.trafficSource" />
              <ModelTag :model="demand.paymentModel" />
            </span>
            <span class="buyer-demands__numbers">
              <span class="buyer-demands__price">{{ dollars(demand.priceCents / 100) }} per lead</span>
              <span><b>{{ demand.left.toLocaleString('en-US') }}</b> {{ demand.left === 1 ? 'lead' : 'leads' }} left</span>
            </span>
          </router-link>
          <router-link v-if="openDemands.length > 5" class="buyer-demands__more" to="/demands">
            +{{ openDemands.length - 5 }} more demands <v-icon icon="mdi-arrow-right" size="14" />
          </router-link>
          </template>
        </UiCard>
        <UiCard title="Top countries" subtitle="By payouts for the period · open a country to see its leads">
          <template #actions>
            <router-link class="dashboard__link" to="/performance">Performance <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <TopGeos mode="supply" :leads="inPeriod" :markup="markup" :loading="loading" />
        </UiCard>
      </div>
    </DashboardSection>

    <DashboardSection
      title="Partner decisions"
      subtitle="CPA leads are paid when the partner approves them. These numbers change as partners set statuses."
      icon="mdi-check-decagram-outline"
      tone="own"
    >
      <StatGrid :count="4">
        <StatCard
          icon="mdi-timer-sand"
          label="Awaiting partners"
          hint="CPA leads sold to partners without a decision yet. You are paid once they are approved."
          tone="warning"
          :value="dollars(current.waitingCents / 100)"
          :note="`${current.waiting.toLocaleString('en-US')} CPA ${current.waiting === 1 ? 'lead' : 'leads'}`"
          :trend="trend.map((item) => item.waiting)"
          trend-color="#d9a13b"
          :loading="loading"
          to="/leads"
        />
        <StatCard
          icon="mdi-check-circle-outline"
          label="Approved"
          tone="success"
          :value="current.approved.toLocaleString('en-US')"
          :note="period.versus"
          :trend="trend.map((item) => item.approved)"
          :trend-color="SUCCESS_STRONG"
          :loading="loading"
          to="/performance"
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
          to="/performance"
        >
          <template #delta><DeltaChip :current="current.rejected" :previous="previous.rejected" good="down" /></template>
        </StatCard>
        <StatCard
          icon="mdi-percent-outline"
          label="Approval rate"
          hint="Approved ÷ CPA leads sold to partners, including the ones still waiting"
          tone="success"
          :value="percent(current.approvalRate)"
          note="of CPA leads sold"
          :trend="trend.map((item) => item.approvalRate)"
          :trend-color="SUCCESS_STRONG"
          :loading="loading"
          to="/performance"
        >
          <template #delta><DeltaChip :current="current.approvalRate" :previous="previous.approvalRate" points /></template>
        </StatCard>
      </StatGrid>

      <div class="dashboard__grid">
        <UiCard title="Recent leads" subtitle="Latest leads you sent and what happened to them">
          <template #actions>
            <router-link class="dashboard__link" to="/leads">All leads <v-icon icon="mdi-arrow-right" size="14" /></router-link>
          </template>
          <RecentLeads :leads="leadStore.counted" :models="models" :markup="markup" :now="now" :loading="loading" />
        </UiCard>
      </div>
    </DashboardSection>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import ChartLegend from '@/components/charts/ChartLegend.vue'
import ComboChart from '@/components/charts/ComboChart.vue'
import CountryPick from '@/components/CountryPick.vue'
import DashboardSection from '@/components/dashboard/DashboardSection.vue'
import GettingStarted, { type StartStep } from '@/components/dashboard/GettingStarted.vue'
import RecentLeads from '@/components/dashboard/RecentLeads.vue'
import TopGeos from '@/components/dashboard/TopGeos.vue'
import WalletActivity from '@/components/dashboard/WalletActivity.vue'
import WalletHero from '@/components/dashboard/WalletHero.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import ModelTag from '@/components/ModelTag.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import TrafficSourceLabel from '@/components/TrafficSourceLabel.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import type { TooltipRow } from '@/charts'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { usePeriodChoice } from '@/composables/usePeriod'
import { availableCaps, isExpired, unclaimed } from '@/demandBook'
import { verticalColor, verticalIcon } from '@/marketOptions'
import { compactDollars, dollars, wholeDollars } from '@/money'
import { SUCCESS_STRONG } from '@/palette'
import { bucketsOf, choicePeriodOf, percent, type Bucket } from '@/purchases'
import type { CabinetLead } from '@/stores/leads'
import { useLeadStore } from '@/stores/leads'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useFundsStore } from '@/stores/funds'
import { useWalletStore } from '@/stores/wallet'
import { supplyTotalsOf } from '@/supply'

const START_HIDDEN_KEY = 'rider:buyer-start-hidden'

const router = useRouter()
const leadStore = useLeadStore()
const market = useMarketStore()
const wallet = useWalletStore()
const funds = useFundsStore()
const session = useSessionStore()

const canSeeWallet = computed(() => session.can('wallet.view') && !session.isTeamScoped)
const choice = usePeriodChoice()
const now = ref(Date.now())
const ready = ref(leadStore.leads.length > 0)
const walletReady = ref(wallet.transactions.length > 0)
const startHidden = ref(readHidden())
let clock: ReturnType<typeof setInterval> | undefined

const loading = computed(() => !ready.value)
const walletLoading = computed(() => !walletReady.value)
const markup = computed(() => session.payload?.user?.organization?.markupPercent ?? 10)
const period = computed(() => choicePeriodOf(choice.value, now.value))
const buckets = computed(() => bucketsOf(period.value))
const partialLast = computed(() => (buckets.value.at(-1)?.to ?? 0) > now.value)

function leadsBetween(from: number, to: number): CabinetLead[] {
  return leadStore.counted.filter((lead) => {
    const at = Date.parse(lead.createdAt)
    return at >= from && at < to
  })
}

function paidBetween(from: number, to: number): number {
  return wallet.transactions
    .filter((transaction) => transaction.kind === 'buyer_lead_credit' && transaction.direction === 'credit')
    .filter((transaction) => {
      const at = Date.parse(transaction.createdAt)
      return at >= from && at < to
    })
    .reduce((sum, transaction) => sum + transaction.amountCents / 100, 0)
}

const inPeriod = computed(() => leadsBetween(period.value.from, period.value.to))
const current = computed(() => supplyTotalsOf(inPeriod.value, markup.value))
const previous = computed(() => supplyTotalsOf(leadsBetween(period.value.previousFrom, period.value.previousTo), markup.value))
const allTime = computed(() => supplyTotalsOf(leadStore.counted, markup.value))
const paidNow = computed(() => paidBetween(period.value.from, period.value.to))
const paidBefore = computed(() => paidBetween(period.value.previousFrom, period.value.previousTo))

const trend = computed(() => buckets.value.map((bucket: Bucket) => {
  const totals = supplyTotalsOf(leadsBetween(bucket.from, bucket.to), markup.value)
  return { ...totals, paid: paidBetween(bucket.from, bucket.to) }
}))

const chartSubtitle = computed(() => (loading.value
  ? `${period.value.title}, ${period.value.unit === 'hour' ? 'by hour' : 'by day'}`
  : `${period.value.title}, ${period.value.unit === 'hour' ? 'by hour' : 'by day'} · ${dollars(paidNow.value)} paid for ${current.value.leads.toLocaleString('en-US')} leads sent${partialLast.value ? ` · ${period.value.unit === 'hour' ? 'this hour' : 'today'} is still filling up` : ''}`))

const presets = computed(() => new Map(market.presets.map((preset) => [preset.id, preset])))
const models = computed(() => new Map(market.presets.map((preset) => [preset.id, preset.paymentModel])))

const openDemands = computed(() => availableCaps(market.caps, market.offers)
  .filter((cap) => !isExpired(cap.serviceOn))
  .map((cap) => {
    const preset = presets.value.get(cap.presetId)
    return {
      key: `${cap.presetId}|${cap.serviceOn ?? 'stock'}`,
      geo: cap.geo,
      trafficSource: cap.trafficSource,
      paymentModel: cap.paymentModel,
      vertical: preset?.vertical ?? '',
      priceCents: preset?.basePriceCents ?? 0,
      left: unclaimed(market.offers, cap.volume, cap.supplied, cap.presetId, cap.serviceOn),
    }
  })
  .sort((left, right) => right.priceCents * right.left - left.priceCents * left.left))

function chartTooltip(index: number): TooltipRow[] {
  const item = trend.value[index]
  if (!item) return []
  return [
    { label: 'Paid', value: dollars(item.paid), color: SUCCESS_STRONG },
    { label: 'Leads sent', value: item.leads.toLocaleString('en-US'), color: '#5b45e8' },
    { label: 'Sold to partners', value: item.sold.toLocaleString('en-US') },
  ]
}

const startSteps = computed((): StartStep[] => {
  const integrated = Boolean(session.payload?.user?.integrationCompletedAt)
  const paid = wallet.transactions.filter((transaction) => transaction.kind === 'buyer_lead_credit')
  const paidTotal = paid.reduce((sum, transaction) => sum + transaction.amountCents / 100, 0)
  return [
    {
      key: 'connect',
      title: 'Connect the API',
      text: 'Copy your key and send a test lead to check the fields.',
      doneText: 'Your test lead came through',
      action: 'Open Integration',
      icon: 'mdi-code-json',
      to: '/integration',
      done: integrated,
    },
    {
      key: 'demand',
      title: 'Accept a demand',
      text: 'Say how many leads you will send for what a partner asks.',
      doneText: `${market.offers.length.toLocaleString('en-US')} accepted so far`,
      action: 'Open Demands',
      icon: 'mdi-layers-outline',
      to: '/demands',
      done: market.offers.length > 0,
    },
    {
      key: 'send',
      title: 'Send real leads',
      text: 'Leads that match a demand are sold to that partner.',
      doneText: `${leadStore.counted.length.toLocaleString('en-US')} leads sent`,
      action: 'Open Integration',
      icon: 'mdi-send-outline',
      to: '/integration',
      done: leadStore.counted.length > 0,
    },
    {
      key: 'paid',
      title: 'Get paid',
      text: 'CPL leads are paid on delivery, CPA leads when the partner approves them.',
      doneText: `${dollars(paidTotal)} paid so far`,
      action: 'Open Transactions',
      icon: 'mdi-cash-check',
      to: '/transactions',
      done: paid.length > 0,
    },
  ]
})

const isNewAccount = computed(() => leadStore.counted.length === 0 && market.offers.length === 0)
const showStart = computed(() => isNewAccount.value && !startHidden.value && !loading.value && startSteps.value.some((step) => !step.done))

function readHidden(): boolean {
  try {
    return localStorage.getItem(START_HIDDEN_KEY) === '1'
  } catch {
    return false
  }
}

function dismissStart(): void {
  startHidden.value = true
  try {
    localStorage.setItem(START_HIDDEN_KEY, '1')
  } catch {
    return
  }
}

const problem = computed(() => leadStore.error || market.error || wallet.error)

async function refresh(): Promise<void> {
  now.value = Date.now()
  const walletLoad = canSeeWallet.value ? wallet.load().finally(() => { walletReady.value = true }) : Promise.resolve()
  const fundsLoad = canSeeWallet.value ? funds.load() : Promise.resolve()
  await Promise.all([leadStore.load(), market.loadCaps(), market.loadOffers(), market.loadPresets(), walletLoad, fundsLoad])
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

<style scoped src="@/styles/dashboard-layout.css"></style>

<style scoped>
.buyer-demands__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  border-radius: 8px;
  color: inherit;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  min-height: 52px;
  padding: 6px 8px;
  text-decoration: none;
}

.buyer-demands__row:hover {
  background: #f6f4ff;
}

.buyer-demands__what {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  font-weight: 600;
  gap: 8px;
  min-width: 0;
}

.buyer-demands__vertical {
  align-items: center;
  display: inline-flex;
}

.buyer-demands__geo {
  flex: none;
  width: auto;
}

.buyer-demands__dot {
  color: var(--lm-muted);
}

.buyer-demands__numbers {
  align-items: flex-end;
  color: var(--lm-muted);
  display: flex;
  flex-direction: column;
  font-size: 12.5px;
  gap: 2px;
  text-align: right;
  white-space: nowrap;
}

.buyer-demands__numbers b {
  color: var(--lm-foreground);
  font-variant-numeric: tabular-nums;
}

.buyer-demands__price {
  color: var(--lm-foreground);
  font-weight: 600;
}

.buyer-demands__more {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 13px;
  font-weight: 700;
  gap: 2px;
  margin-top: 10px;
  padding: 0 8px;
  text-decoration: none;
}
</style>
