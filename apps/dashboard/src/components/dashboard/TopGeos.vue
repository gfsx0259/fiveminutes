<template>
  <div class="top-geos">
    <div class="top-geos__row top-geos__row--head" :class="{ 'top-geos__row--status': status }">
      <span>Country</span>
      <span>{{ shareTitle }}</span>
      <span v-for="column in columns" :key="column" class="top-geos__num">{{ column }}</span>
    </div>
    <template v-if="loading">
      <div v-for="index in 5" :key="index" class="top-geos__row" :class="{ 'top-geos__row--status': status }">
        <UiSkeleton width="70%" />
        <UiSkeleton height="6px" />
        <UiSkeleton v-for="column in columns" :key="column" />
      </div>
    </template>
    <UiEmpty
      v-else-if="rows.length === 0"
      :icon="empty.icon"
      :title="empty.title"
      :text="empty.text"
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
      <span class="top-geos__bar" :data-tone="status || supply ? 'own' : 'market'"><i :style="{ width: `${row.share * 100}%` }" /></span>
      <span v-for="(cell, index) in row.cells" :key="index" class="top-geos__num" :class="cell.tone ? `top-geos__${cell.tone}` : ''">
        <b v-if="cell.strong">{{ cell.text }}</b>
        <template v-else>{{ cell.text }}</template>
      </span>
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
import type { CabinetLead } from '@/stores/leads'
import { supplyTotalsOf } from '@/supply'

interface Cell {
  text: string
  strong?: boolean
  tone?: 'good' | 'bad'
}

interface Row {
  country: string
  share: number
  cells: Cell[]
}

const props = withDefaults(defineProps<{
  purchases?: Purchase[]
  leads?: CabinetLead[]
  markup?: number
  mode?: 'spend' | 'status' | 'supply'
  loading?: boolean
}>(), {
  purchases: () => [],
  leads: () => [],
  markup: 10,
  mode: 'spend',
  loading: false,
})

const status = computed(() => props.mode === 'status')
const supply = computed(() => props.mode === 'supply')

const columns = computed(() => {
  if (status.value) return ['CPA leads', 'Approved', 'Rejected', 'Waiting', 'CR']
  if (supply.value) return ['Leads', 'Sold %', 'Paid']
  return ['Leads', 'Avg cost', 'Spent']
})

const shareTitle = computed(() => {
  if (status.value) return ''
  return supply.value ? 'Share of payouts' : 'Share of spend'
})

const empty = computed(() => {
  if (status.value) return { icon: 'mdi-check-decagram-outline', title: 'No statuses for the period', text: 'Mark CPA leads approved or rejected in My leads and CR by country appears here.' }
  if (supply.value) return { icon: 'mdi-earth', title: 'No leads for the period', text: 'Countries you send leads from show up here with what they earned you.' }
  return { icon: 'mdi-earth', title: 'No purchases for the period', text: 'Countries you buy leads in show up here with their share of spend.' }
})

const rows = computed((): Row[] => {
  if (supply.value) {
    const grouped = new Map<string, CabinetLead[]>()
    for (const lead of props.leads) {
      const country = lead.country || '—'
      grouped.set(country, [...(grouped.get(country) ?? []), lead])
    }
    const all = [...grouped.entries()].map(([country, leads]) => ({ country, ...supplyTotalsOf(leads, props.markup) }))
    const top = all.sort((left, right) => right.earnedCents - left.earnedCents || right.leads - left.leads).slice(0, 6)
    const max = Math.max(1, ...top.map((row) => row.earnedCents))
    return top.map((row) => ({
      country: row.country,
      share: row.earnedCents / max,
      cells: [
        { text: row.leads.toLocaleString('en-US') },
        { text: percent(row.soldRate) },
        { text: wholeDollars(row.earnedCents / 100), strong: true },
      ],
    }))
  }
  const all = reportTree(props.purchases, ['country']).map((node) => ({ country: node.value || '—', ...node.totals }))
  if (status.value) {
    return all
      .filter((row) => row.approved + row.rejected + row.pending > 0)
      .sort((left, right) => right.approvalRate - left.approvalRate || right.approved - left.approved)
      .slice(0, 6)
      .map((row) => ({
        country: row.country,
        share: row.approvalRate,
        cells: [
          { text: (row.approved + row.rejected + row.pending).toLocaleString('en-US') },
          { text: row.approved.toLocaleString('en-US'), tone: 'good' as const },
          { text: row.rejected.toLocaleString('en-US'), tone: 'bad' as const },
          { text: row.pending.toLocaleString('en-US') },
          { text: percent(row.approvalRate), strong: true },
        ],
      }))
  }
  const top = all.sort((left, right) => right.spent - left.spent).slice(0, 6)
  const maxSpent = Math.max(1, ...top.map((row) => row.spent))
  return top.map((row) => ({
    country: row.country,
    share: row.spent / maxSpent,
    cells: [
      { text: row.leads.toLocaleString('en-US') },
      { text: dollars(row.averageCost) },
      { text: wholeDollars(row.spent), strong: true },
    ],
  }))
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
