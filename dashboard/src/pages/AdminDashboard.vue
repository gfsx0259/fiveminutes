<template>
  <div class="dashboard admin-dashboard">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Health of the marketplace: leads, money and what needs you now.</p>
      </div>
      <div class="dashboard__actions">
        <PeriodPicker v-model="choice" :now="now" />
      </div>
    </div>

    <AdminPreviewBanner />

    <AttentionCenter :items="attention" :loading="requestsLoading" />

    <MoneyHero
      :position="position"
      :fee-today-cents="today.feeCents"
      :spend-today-cents="today.spendCents"
      :requests="desk.pending"
      :requests-loading="requestsLoading"
    />

    <DashboardSection
      title="Marketplace"
      :subtitle="`Leads that came in and were sold, and the money that moved · ${period.title}, ${period.versus}`"
      icon="mdi-swap-horizontal"
    >
      <div class="admin-dashboard__figures">
        <div class="admin-dashboard__figures-grid">
          <StatCard
            icon="mdi-tray-arrow-down"
            label="Leads received"
            hint="Leads affiliates sent in the period, sold or not. Test leads are not counted."
            :value="count(current.received)"
            :note="period.versus"
            :trend="trend.map((item) => item.received)"
            to="/buyers"
          >
            <template #delta><DeltaChip :current="current.received" :previous="previous.received" /></template>
          </StatCard>
          <StatCard
            icon="mdi-handshake-outline"
            label="Sold to partners"
            hint="Leads matched to a partner order. The rest went to stock."
            tone="info"
            :value="count(current.sold)"
            :note="`${percent(soldRate)} of received`"
            :trend="trend.map((item) => item.sold)"
            trend-color="#345caa"
            to="/performance"
          >
            <template #delta><DeltaChip :current="current.sold" :previous="previous.sold" /></template>
          </StatCard>
          <StatCard
            icon="mdi-cash-minus"
            label="Partner spend"
            hint="What partners were charged for the leads they got, at catalog price"
            :value="wholeDollars(current.spendCents / 100)"
            :note="period.versus"
            :trend="trend.map((item) => item.spendCents)"
            :to="{ path: '/ledger', query: { type: 'charge' } }"
          >
            <template #delta><DeltaChip :current="current.spendCents / 100" :previous="previous.spendCents / 100" :format="wholeDollars" /></template>
          </StatCard>
          <StatCard
            icon="mdi-cash-check"
            label="Paid to affiliates"
            hint="Credited to affiliates: CPL leads on delivery, CPA leads when the partner approves them"
            tone="success"
            :value="wholeDollars(current.paidCents / 100)"
            :note="period.versus"
            :trend="trend.map((item) => item.paidCents)"
            :trend-color="SUCCESS_STRONG"
            :to="{ path: '/ledger', query: { type: 'buyer_credit' } }"
          >
            <template #delta><DeltaChip :current="current.paidCents / 100" :previous="previous.paidCents / 100" :format="wholeDollars" /></template>
          </StatCard>
          <StatCard
            icon="mdi-bank-outline"
            label="Platform fee"
            hint="The organization's revenue: the markup on each lead partners buy"
            :value="wholeDollars(current.feeCents / 100)"
            :note="current.spendCents >= 1 ? `${percent(current.feeCents / current.spendCents)} of partner spend` : 'No partner spend'"
            :trend="trend.map((item) => item.feeCents)"
            to="/performance"
          >
            <template #delta><DeltaChip :current="current.feeCents / 100" :previous="previous.feeCents / 100" :format="wholeDollars" /></template>
          </StatCard>
          <StatCard
            icon="mdi-check-decagram-outline"
            label="Approval rate"
            hint="Approved ÷ leads partners decided on, approved or rejected. Leads still waiting are not counted."
            tone="success"
            :value="approval === null ? '—' : percent(approval)"
            :note="`${count(current.approved)} of ${count(current.approved + current.rejected)} decided`"
            :trend="trend.map((item) => decidedRate(item) ?? 0)"
            :trend-color="SUCCESS_STRONG"
            to="/partners"
          >
            <template #delta><DeltaChip :current="approval ?? 0" :previous="decidedRate(previous) ?? 0" points /></template>
          </StatCard>
        </div>
      </div>

      <div class="dashboard__grid dashboard__grid--main admin-dashboard__market">
        <MarketChart :period="period" :buckets="buckets" :trend="trend" :totals="current" :partial-last="partialLast" />
        <UiCard title="Lead flow" subtitle="Where the leads received in the period went">
          <LeadFlow :totals="current" />
        </UiCard>
      </div>
    </DashboardSection>

    <DashboardSection
      title="Accounts"
      :subtitle="`Who drove the market · ${period.title}`"
      icon="mdi-account-group-outline"
    >
      <div class="admin-dashboard__leaders">
        <div class="admin-dashboard__leaders-grid">
          <UiCard title="Top partners" subtitle="By spend">
            <template #actions>
              <RouterLink class="dashboard__link" to="/partners">All partners <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topPartners"
              name-title="Partner"
              secondary-title="Leads"
              primary-title="Spend"
              :empty="{ icon: 'mdi-briefcase-outline', title: 'No partner spend', text: 'Partners who buy leads in the period show up here.' }"
            />
          </UiCard>
          <UiCard title="Top affiliates" subtitle="By earned">
            <template #actions>
              <RouterLink class="dashboard__link" to="/buyers">All affiliates <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topBuyers"
              name-title="Affiliate"
              secondary-title="Sold %"
              primary-title="Earned"
              :empty="{ icon: 'mdi-account-arrow-up-outline', title: 'No affiliate earnings', text: 'Affiliates whose leads are sold in the period show up here.' }"
            />
          </UiCard>
          <UiCard title="Top countries" subtitle="By leads sold">
            <template #actions>
              <RouterLink class="dashboard__link" to="/performance">Performance <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topCountries"
              name-title="Country"
              secondary-title="Spend"
              primary-title="Sold"
              :empty="{ icon: 'mdi-earth', title: 'No leads sold', text: 'Countries where partners buy leads show up here.' }"
            />
          </UiCard>
        </div>
      </div>

      <div class="dashboard__grid">
        <UiCard title="Latest activity" subtitle="Changes by admins, accounts and the system">
          <template #actions>
            <RouterLink class="dashboard__link" to="/activity">Open Activity <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
          </template>
          <LatestActivity :entries="demo.world.activity.slice(0, 6)" :now="now" />
        </UiCard>
      </div>
    </DashboardSection>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { DAY, lastLeadAt, runwayDays } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import AttentionCenter from '@/components/admin/dashboard/AttentionCenter.vue'
import LatestActivity from '@/components/admin/dashboard/LatestActivity.vue'
import LeadFlow from '@/components/admin/dashboard/LeadFlow.vue'
import LeaderList, { type LeaderRow } from '@/components/admin/dashboard/LeaderList.vue'
import MarketChart from '@/components/admin/dashboard/MarketChart.vue'
import MoneyHero from '@/components/admin/dashboard/MoneyHero.vue'
import { attentionOf } from '@/components/admin/dashboard/attention'
import {
  count,
  countriesOf,
  decidedRate,
  marketOf,
  moneyPositionOf,
  rolesOf,
  rowsWithin,
  slicesOf,
  spanOf,
} from '@/components/admin/dashboard/marketMetrics'
import DashboardSection from '@/components/dashboard/DashboardSection.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import UiCard from '@/components/ui/UiCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { compactDollars, wholeDollars } from '@/money'
import { SUCCESS_STRONG } from '@/palette'
import { bucketsOf, choicePeriodOf, percent, startOfDay } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useFundsDeskStore } from '@/stores/fundsDesk'

const LEADERS = 5

const demo = useAdminDemoStore()
const desk = useFundsDeskStore()
const choice = usePeriodChoice()
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const period = computed(() => choicePeriodOf(choice.value, now.value))
const buckets = computed(() => bucketsOf(period.value))
const partialLast = computed(() => (buckets.value.at(-1)?.to ?? 0) > now.value)
const roles = computed(() => rolesOf(demo.world))
const rows = computed(() => rowsWithin(demo.world, Math.min(period.value.from, period.value.previousFrom), period.value.to))
const slices = computed(() => slicesOf(rows.value, period.value.from, period.value.to, demo.world.now))
const current = computed(() => marketOf(slices.value, roles.value))
const previous = computed(() => marketOf(slicesOf(rows.value, period.value.previousFrom, period.value.previousTo, demo.world.now), roles.value))
const trend = computed(() => buckets.value.map((bucket) => marketOf(slicesOf(rows.value, bucket.from, bucket.to, demo.world.now), roles.value)))
const soldRate = computed(() => (current.value.received >= 1 ? current.value.sold / current.value.received : 0))
const approval = computed(() => decidedRate(current.value))

const today = computed(() => {
  const from = startOfDay(now.value)
  return marketOf(slicesOf(rowsWithin(demo.world, from, now.value + 1), from, now.value + 1, demo.world.now), roles.value)
})

const position = computed(() => moneyPositionOf(demo.world))
const requestsLoading = computed(() => desk.loading && !desk.desk)
const attention = computed(() => attentionOf(demo.world, desk.pending, now.value))

const topPartners = computed((): LeaderRow[] => {
  const ranked = demo.partners
    .map((account) => ({ account, slice: slices.value.get(account.id) }))
    .filter((row) => (row.slice?.moneyCents ?? 0) >= 1)
    .sort((left, right) => (right.slice?.moneyCents ?? 0) - (left.slice?.moneyCents ?? 0))
    .slice(0, LEADERS)
  const max = ranked[0]?.slice?.moneyCents || 1
  return ranked.map(({ account, slice }) => {
    const days = account.status === 'active' ? runwayDays(demo.world, account) : null
    return {
      key: account.id,
      accountId: account.id,
      country: null,
      share: (slice?.moneyCents ?? 0) / max,
      primary: wholeDollars((slice?.moneyCents ?? 0) / 100),
      secondary: count(slice?.sold ?? 0),
      warning: days !== null && days < 2
        ? { tone: days < 1 ? 'danger' : 'warning', text: `Balance covers about ${spanOf(Math.max(0, days) * DAY)} of buying` }
        : null,
    }
  })
})

const topBuyers = computed((): LeaderRow[] => {
  const ranked = demo.buyers
    .map((account) => ({ account, slice: slices.value.get(account.id) }))
    .filter((row) => (row.slice?.moneyCents ?? 0) >= 1)
    .sort((left, right) => (right.slice?.moneyCents ?? 0) - (left.slice?.moneyCents ?? 0))
    .slice(0, LEADERS)
  const max = ranked[0]?.slice?.moneyCents || 1
  return ranked.map(({ account, slice }) => {
    const last = account.status === 'active' ? lastLeadAt(demo.world, account) : null
    const leads = slice?.leads ?? 0
    return {
      key: account.id,
      accountId: account.id,
      country: null,
      share: (slice?.moneyCents ?? 0) / max,
      primary: wholeDollars((slice?.moneyCents ?? 0) / 100),
      secondary: leads >= 1 ? percent((slice?.sold ?? 0) / leads) : '—',
      warning: last !== null && now.value - last > DAY
        ? { tone: 'warning', text: `No leads for ${spanOf(now.value - last)}` }
        : null,
    }
  })
})

const topCountries = computed((): LeaderRow[] => {
  const ranked = countriesOf(demo.world, slices.value)
    .filter((row) => row.sold >= 0.5)
    .sort((left, right) => right.sold - left.sold)
    .slice(0, LEADERS)
  const max = ranked[0]?.sold || 1
  return ranked.map((row) => ({
    key: row.country,
    accountId: null,
    country: row.country,
    share: row.sold / max,
    primary: count(row.sold),
    secondary: compactDollars(row.spendCents / 100),
    warning: null,
  }))
})

onMounted(() => {
  if (!desk.desk && !desk.loading) void desk.load()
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
.admin-dashboard__market {
  grid-template-columns: minmax(0, 1.7fr) minmax(320px, 1fr);
}

@media (max-width: 1100px) {
  .admin-dashboard__market {
    grid-template-columns: minmax(0, 1fr);
  }
}

.admin-dashboard__figures {
  container-type: inline-size;
  min-width: 0;
}

.admin-dashboard__figures-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr);
}

@container (min-width: 680px) {
  .admin-dashboard__figures-grid {
    gap: 16px;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@container (min-width: 900px) {
  .admin-dashboard__figures-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

.admin-dashboard__leaders {
  container-type: inline-size;
  min-width: 0;
}

.admin-dashboard__leaders-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: minmax(0, 1fr);
}

@container (min-width: 1000px) {
  .admin-dashboard__leaders-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
