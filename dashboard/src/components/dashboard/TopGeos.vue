<template>
  <div class="top-geos">
    <div class="top-geos__row top-geos__row--head" :class="{ 'top-geos__row--status': status }">
      <span>Country</span>
      <span>{{ status ? '' : 'Share of spend' }}</span>
      <template v-if="status">
        <span class="top-geos__num">CPA leads</span>
        <span class="top-geos__num">Approved</span>
        <span class="top-geos__num">Rejected</span>
        <span class="top-geos__num">Waiting</span>
        <span class="top-geos__num">CR</span>
      </template>
      <template v-else>
        <span class="top-geos__num">Leads</span>
        <span class="top-geos__num">Avg cost</span>
        <span class="top-geos__num">Spent</span>
      </template>
    </div>
    <template v-if="loading">
      <div v-for="index in 5" :key="index" class="top-geos__row" :class="{ 'top-geos__row--status': status }">
        <UiSkeleton width="70%" />
        <UiSkeleton height="6px" />
        <UiSkeleton />
        <UiSkeleton />
        <UiSkeleton />
      </div>
    </template>
    <UiEmpty
      v-else-if="rows.length === 0"
      :icon="status ? 'mdi-check-decagram-outline' : 'mdi-earth'"
      :title="status ? 'No statuses for the period' : 'No purchases for the period'"
      :text="status ? 'Mark CPA leads approved or rejected in My leads and CR by country appears here.' : 'Countries you buy leads in show up here with their share of spend.'"
      compact
      plain
    />
    <router-link
      v-for="row in loading ? [] : rows"
      :key="row.country"
      class="top-geos__row top-geos__row--link"
      :class="{ 'top-geos__row--status': status }"
      :to="{ path: '/leads', query: { fc: row.country } }"
      :title="`Open leads from ${countryName(row.country)}`"
    >
      <span class="top-geos__country">
        <CountryPick :code="row.country" />
        <span class="top-geos__name">{{ countryName(row.country) }}</span>
      </span>
      <span class="top-geos__bar" :data-tone="status ? 'own' : 'market'"><i :style="{ width: `${row.share * 100}%` }" /></span>
      <template v-if="status">
        <span class="top-geos__num">{{ (row.approved + row.rejected + row.pending).toLocaleString('en-US') }}</span>
        <span class="top-geos__num top-geos__good">{{ row.approved.toLocaleString('en-US') }}</span>
        <span class="top-geos__num top-geos__bad">{{ row.rejected.toLocaleString('en-US') }}</span>
        <span class="top-geos__num">{{ row.pending.toLocaleString('en-US') }}</span>
        <span class="top-geos__num"><b>{{ percent(row.approvalRate) }}</b></span>
      </template>
      <template v-else>
        <span class="top-geos__num">{{ row.leads.toLocaleString('en-US') }}</span>
        <span class="top-geos__num">{{ dollars(row.averageCost) }}</span>
        <span class="top-geos__num"><b>{{ wholeDollars(row.spent) }}</b></span>
      </template>
    </router-link>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CountryPick from '@/components/CountryPick.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import { countryName } from '@/countries'
import { dollars, wholeDollars } from '@/money'
import { percent, type Purchase } from '@/purchases'
import { reportTree } from '@/reportFields'

const props = withDefaults(defineProps<{
  purchases: Purchase[]
  mode?: 'spend' | 'status'
  loading?: boolean
}>(), {
  mode: 'spend',
  loading: false,
})

const status = computed(() => props.mode === 'status')

const rows = computed(() => {
  const all = reportTree(props.purchases, ['country']).map((node) => ({ country: node.value || '—', ...node.totals }))
  if (status.value) {
    return all
      .filter((row) => row.approved + row.rejected + row.pending > 0)
      .sort((left, right) => right.approvalRate - left.approvalRate || right.approved - left.approved)
      .slice(0, 6)
      .map((row) => ({ ...row, share: row.approvalRate }))
  }
  const top = all.sort((left, right) => right.spent - left.spent).slice(0, 6)
  const maxSpent = Math.max(1, ...top.map((row) => row.spent))
  return top.map((row) => ({ ...row, share: row.spent / maxSpent }))
})
</script>

<style scoped>
.top-geos {
  container-type: inline-size;
  display: flex;
  flex-direction: column;
}

.top-geos__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  font-size: 13px;
  gap: 10px;
  grid-template-columns: minmax(120px, 1.6fr) minmax(40px, 1.4fr) 52px 72px 80px;
  min-height: 42px;
  padding: 0 12px;
}

.top-geos__row:last-child {
  border-bottom: 0;
}

.top-geos__row.top-geos__row--status {
  grid-template-columns: minmax(120px, 1.4fr) minmax(40px, 1fr) repeat(5, 68px);
}

.top-geos__good {
  color: var(--success-strong);
}

.top-geos__bad {
  color: #c42f50;
}

.top-geos__row--link {
  border-radius: 8px;
  color: inherit;
  text-decoration: none;
  transition: background 0.12s ease;
}

.top-geos__row--link:hover {
  background: #f6f4ff;
}

.top-geos__row--head {
  background: var(--lm-lavender);
  border-bottom: 0;
  border-radius: 10px 10px 0 0;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  min-height: 34px;
  white-space: nowrap;
}

.top-geos__country {
  align-items: center;
  display: inline-flex;
  font-weight: 600;
  gap: 8px;
  min-width: 0;
}

.top-geos__country > .country-pick {
  flex: none;
  width: auto;
}

.top-geos__name {
  color: var(--lm-muted);
  font-weight: 400;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.top-geos__bar {
  background: var(--lm-lavender);
  border-radius: 999px;
  height: 8px;
  overflow: hidden;
}

.top-geos__bar i {
  background: linear-gradient(90deg, #8d7bf5, #5b45e8);
  border-radius: 999px;
  display: block;
  height: 100%;
}

.top-geos__bar[data-tone='own'] {
  background: var(--success-soft);
}

.top-geos__bar[data-tone='own'] i {
  background: var(--success-strong);
}

.top-geos__num {
  font-variant-numeric: tabular-nums;
  text-align: right;
}

.top-geos__empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 16px 12px;
}

@container (max-width: 640px) {
  .top-geos__row.top-geos__row--status {
    grid-template-columns: minmax(110px, 1fr) repeat(5, 58px);
  }

  .top-geos__row--status > :nth-child(2) {
    display: none;
  }
}

@container (max-width: 470px) {
  .top-geos__row {
    grid-template-columns: minmax(100px, 1fr) minmax(40px, 1fr) 76px;
  }

  .top-geos__row > :nth-child(3),
  .top-geos__row > :nth-child(4) {
    display: none;
  }

  .top-geos__row.top-geos__row--status {
    grid-template-columns: minmax(100px, 1fr) repeat(3, 60px);
  }

  .top-geos__row--status > :nth-child(3),
  .top-geos__row--status > :nth-child(4) {
    display: block;
  }

  .top-geos__row--status > :nth-child(5),
  .top-geos__row--status > :nth-child(6) {
    display: none;
  }
}

@container (max-width: 380px) {
  .top-geos__name {
    display: none;
  }
}
</style>
