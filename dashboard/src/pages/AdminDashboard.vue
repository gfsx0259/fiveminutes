<template>
  <div class="dashboard admin-dashboard">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Health of the marketplace: leads, money and what needs you now.</p>
      </div>
      <div class="dashboard__actions">
        <UiSegmented v-model="scope" :items="scopeItems" aria-label="Whose companies" />
        <PeriodPicker v-model="choice" :now="now" />
      </div>
    </div>

    <AdminPreviewBanner />

    <p v-if="mine" class="admin-dashboard__scope">
      <v-icon icon="mdi-account-filter-outline" size="16" />
      <span>
        Showing the {{ plural(mineIds.size, 'company', 'companies') }} you manage in attention, leaders and activity.
        Market figures and the money position stay whole.
      </span>
      <RouterLink :to="{ path: '/companies', query: { manager: me } }">Open my companies</RouterLink>
    </p>

    <AttentionCenter :items="attention" :loading="requestsLoading" :mine="mine" />

    <MoneyHero
      :position="position"
      :fee-today-cents="today.feeCents"
      :spend-today-cents="today.spendCents"
      :requests="desk.pending"
      :requests-loading="requestsLoading"
    />

    <DashboardSection
      title="Marketplace"
      :subtitle="`Leads that came in and were sold, and the money that moved${mine ? ' · whole market' : ''} · ${period.title}, ${period.versus}`"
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
            to="/leads"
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
            :to="{ path: '/companies', query: { type: 'partner' } }"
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
      :subtitle="`${mine ? 'Who drove your companies' : 'Who drove the market'} · ${period.title}`"
      icon="mdi-account-group-outline"
    >
      <div class="admin-dashboard__leaders">
        <div class="admin-dashboard__leaders-grid">
          <UiCard title="Top partners" subtitle="By spend">
            <template #actions>
              <RouterLink class="dashboard__link" :to="companiesTo('partner')">{{ mine ? 'My partners' : 'All partners' }} <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topPartners"
              name-title="Partner"
              secondary-title="Leads"
              primary-title="Spend"
              :empty="{ icon: 'mdi-briefcase-outline', title: 'No partner spend', text: mine ? 'None of your partners bought leads in the period.' : 'Partners who buy leads in the period show up here.' }"
            />
          </UiCard>
          <UiCard title="Top affiliates" subtitle="By earned">
            <template #actions>
              <RouterLink class="dashboard__link" :to="companiesTo('affiliate')">{{ mine ? 'My affiliates' : 'All affiliates' }} <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topBuyers"
              name-title="Affiliate"
              secondary-title="Sold %"
              primary-title="Earned"
              :empty="{ icon: 'mdi-account-arrow-up-outline', title: 'No affiliate earnings', text: mine ? 'None of your affiliates had leads sold in the period.' : 'Affiliates whose leads are sold in the period show up here.' }"
            />
          </UiCard>
          <UiCard title="Top countries" :subtitle="mine ? 'By leads sold, your companies' : 'By leads sold'">
            <template #actions>
              <RouterLink class="dashboard__link" to="/performance">Performance <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
            </template>
            <LeaderList
              :rows="topCountries"
              name-title="Country"
              secondary-title="Spend"
              primary-title="Sold"
              :empty="{ icon: 'mdi-earth', title: 'No leads sold', text: mine ? 'Your companies sold no leads in the period.' : 'Countries where partners buy leads show up here.' }"
            />
          </UiCard>
        </div>
      </div>

      <div class="dashboard__grid">
        <UiCard title="Latest activity" :subtitle="mine ? 'Changes on your companies' : 'Changes by admins, companies and the system'">
          <template #actions>
            <RouterLink class="dashboard__link" to="/activity">Open Activity <v-icon icon="mdi-arrow-right" size="14" /></RouterLink>
          </template>
          <LatestActivity :entries="activity" :now="now" :mine="mine" />
        </UiCard>
      </div>
    </DashboardSection>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter, type RouteLocationRaw } from 'vue-router'
import { DAY, accountPath, lastLeadAt, riskOf, runwayDays, type DemoAccount } from '@/adminDemo'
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
  plural,
  rolesOf,
  rowsWithin,
  slicesOf,
  spanOf,
} from '@/components/admin/dashboard/marketMetrics'
import DashboardSection from '@/components/dashboard/DashboardSection.vue'
import DeltaChip from '@/components/DeltaChip.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiCard from '@/components/ui/UiCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { compactDollars, wholeDollars } from '@/money'
import { SUCCESS_STRONG } from '@/palette'
import { bucketsOf, choicePeriodOf, percent, startOfDay } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useFundsDeskStore } from '@/stores/fundsDesk'
import { useSessionStore } from '@/stores/session'

const LEADERS = 5

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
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
const marketSlices = computed(() => slicesOf(rows.value, period.value.from, period.value.to, demo.world.now))
const current = computed(() => marketOf(marketSlices.value, roles.value))
const previous = computed(() => marketOf(slicesOf(rows.value, period.value.previousFrom, period.value.previousTo, demo.world.now), roles.value))
const trend = computed(() => buckets.value.map((bucket) => marketOf(slicesOf(rows.value, bucket.from, bucket.to, demo.world.now), roles.value)))
const soldRate = computed(() => (current.value.received >= 1 ? current.value.sold / current.value.received : 0))
const approval = computed(() => decidedRate(current.value))

const today = computed(() => {
  const from = startOfDay(now.value)
  return marketOf(slicesOf(rowsWithin(demo.world, from, now.value + 1), from, now.value + 1, demo.world.now), roles.value)
})

const position = computed(() => moneyPositionOf(demo.world))
const scopeItems = [
  { title: 'Everything', value: 'all' },
  { title: 'Mine', value: 'mine' },
]
const me = computed(() => session.payload?.user?.email ?? '')
const scope = computed({
  get: () => (route.query.scope === 'mine' ? 'mine' : 'all'),
  set: (value: string) => {
    void router.replace({ query: { ...route.query, scope: value === 'mine' ? 'mine' : undefined } })
  },
})
const mine = computed(() => scope.value === 'mine')
const mineIds = computed(() => new Set(demo.accounts.filter((account) => account.manager === me.value).map((account) => account.id)))
const slices = computed(() => {
  if (!mine.value) return marketSlices.value
  return new Map([...marketSlices.value].filter(([id]) => mineIds.value.has(id)))
})
const activity = computed(() => demo.world.activity
  .filter((entry) => !mine.value || (entry.target?.kind === 'account' && mineIds.value.has(entry.target.id)))
  .slice(0, 6))

function companiesTo(type: 'partner' | 'affiliate'): RouteLocationRaw {
  return { path: '/companies', query: mine.value ? { type, manager: me.value } : { type } }
}

function stageBadge(account: DemoAccount): LeaderRow['badge'] {
  if (account.status === 'blocked' || account.status === 'paused') {
    return { text: account.status === 'blocked' ? 'Blocked' : 'Paused', title: 'Open the company card', tone: 'warning', to: accountPath(account) }
  }
  if (account.stage === 'active') return null
  const title = demo.world.pipelines[account.role].find((stage) => stage.id === account.stage)?.title ?? account.stage
  return {
    text: title,
    title: `In the pipeline: ${title}`,
    tone: account.stage === 'stalled' ? 'warning' : 'info',
    to: { path: '/pipeline', query: { type: account.role === 'partner' ? 'partner' : 'affiliate' } },
  }
}

function riskBadge(account: DemoAccount): LeaderRow['badge'] {
  const risk = riskOf(demo.world, account)
  if (risk.level !== 'high') return null
  return { text: `Risk ${risk.score}%`, title: 'High risk score. Open the company card', tone: 'danger', to: accountPath(account) }
}

const requestsLoading = computed(() => desk.loading && !desk.desk)
const attention = computed(() => attentionOf(demo.world, desk.pending, now.value, mine.value ? me.value : null))

const topPartners = computed((): LeaderRow[] => {
  const ranked = demo.partners
    .filter((account) => !mine.value || mineIds.value.has(account.id))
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
      badge: stageBadge(account),
      primaryTo: { path: '/ledger', query: { account: account.id, type: 'charge' } },
      secondaryTo: { path: '/deliveries', query: { partner: account.id } },
      warning: days !== null && days < 2
        ? { tone: days < 1 ? 'danger' : 'warning', text: `Balance covers about ${spanOf(Math.max(0, days) * DAY)} of buying` }
        : null,
    }
  })
})

const topBuyers = computed((): LeaderRow[] => {
  const ranked = demo.buyers
    .filter((account) => !mine.value || mineIds.value.has(account.id))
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
      badge: riskBadge(account) ?? stageBadge(account),
      primaryTo: { path: '/ledger', query: { account: account.id, type: 'buyer_credit' } },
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
    primaryTo: { path: '/leads', query: { fc: row.country } },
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
.admin-dashboard__scope {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 12px;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 4px 8px;
  margin: 0 0 16px;
  padding: 10px 14px;
}

.admin-dashboard__scope span {
  flex: 1 1 260px;
  min-width: 0;
}

.admin-dashboard__scope a {
  color: var(--lm-primary);
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}

.admin-dashboard__scope a:hover {
  text-decoration: underline;
}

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
