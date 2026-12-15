<template>
  <div class="dashboard admin-dashboard">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Leads that came in and were sold, and the money that moved, {{ period.versus }}.</p>
      </div>
      <div class="dashboard__actions">
        <PeriodPicker v-model="choice" :now="now" />
      </div>
    </div>

    <div class="admin-dashboard__figures">
      <div class="admin-dashboard__figures-grid">
        <StatCard
          icon="mdi-tray-arrow-down"
          label="Received"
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
          label="Sold"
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
      </div>
    </div>

    <div class="dashboard__grid dashboard__grid--main admin-dashboard__market">
      <MarketChart :period="period" :buckets="buckets" :trend="trend" :totals="current" :partial-last="partialLast" />
      <UiCard title="Lead flow" subtitle="Where the leads received in the period went">
        <LeadFlow :totals="current" />
      </UiCard>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import LeadFlow from '@/components/admin/dashboard/LeadFlow.vue'
import MarketChart from '@/components/admin/dashboard/MarketChart.vue'
import { count, marketOf, rolesOf, rowsWithin, slicesOf } from '@/components/admin/dashboard/marketMetrics'
import DeltaChip from '@/components/DeltaChip.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatCard from '@/components/ui/StatCard.vue'
import UiCard from '@/components/ui/UiCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { wholeDollars } from '@/money'
import { bucketsOf, choicePeriodOf, percent } from '@/purchases'
import { useDeskStore } from '@/stores/desk'

const desk = useDeskStore()
const choice = usePeriodChoice()
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const period = computed(() => choicePeriodOf(choice.value, now.value))
const buckets = computed(() => bucketsOf(period.value))
const partialLast = computed(() => (buckets.value.at(-1)?.to ?? 0) > now.value)
const roles = computed(() => rolesOf(desk.world))
const rows = computed(() => rowsWithin(desk.world, Math.min(period.value.from, period.value.previousFrom), period.value.to))
const current = computed(() => marketOf(slicesOf(rows.value, period.value.from, period.value.to, desk.world.now), roles.value))
const previous = computed(() => marketOf(slicesOf(rows.value, period.value.previousFrom, period.value.previousTo, desk.world.now), roles.value))
const trend = computed(() => buckets.value.map((bucket) => marketOf(slicesOf(rows.value, bucket.from, bucket.to, desk.world.now), roles.value)))
const soldRate = computed(() => (current.value.received >= 1 ? current.value.sold / current.value.received : 0))

onMounted(() => {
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
  margin-bottom: 16px;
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

@container (min-width: 1000px) {
  .admin-dashboard__figures-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
</style>
