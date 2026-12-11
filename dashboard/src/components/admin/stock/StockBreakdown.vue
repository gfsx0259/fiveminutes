<template>
  <UiCard title="Where the stock is" subtitle="Click a row to see its lots below." class="stock-groups">
    <template #actions>
      <UiSegmented v-model="byModel" :items="BY_ITEMS" />
    </template>

    <div class="stock-groups__head" aria-hidden="true">
      <span>{{ BY_ITEMS.find((item) => item.value === by)?.title }}</span>
      <span class="stock-groups__head-bar">Age</span>
      <span>Leads</span>
      <span>Shelf value</span>
    </div>
    <p v-if="rows.length === 0" class="stock-groups__empty">No leads in stock.</p>
    <button
      v-for="row in visible"
      :key="row.key"
      type="button"
      class="stock-groups__row"
      :aria-pressed="active === row.key"
      @click="emit('pick', by, row.key)"
    >
      <span class="stock-groups__name">
        <CountryFlag v-if="by === 'country'" :code="row.key" :size="16" />
        <i v-else-if="by === 'supplier'" class="stock-groups__dot" />
        <v-icon v-else :icon="verticalIcon(row.key.toLowerCase())" :color="verticalColor(row.key.toLowerCase())" size="16" />
        <span>
          <b>{{ row.title }}</b>
          <small>{{ countText(row.lots, 'lot', 'lots') }}</small>
        </span>
      </span>
      <ZoneBar class="stock-groups__bar" :slices="row.slices" />
      <span class="stock-groups__count">
        <b>{{ row.count.toLocaleString('en-US') }}</b>
        <small v-if="row.leaving" class="stock-groups__leaving">{{ row.leaving }} leaving</small>
      </span>
      <span class="stock-groups__value">{{ dollars(row.valueCents / 100) }}</span>
    </button>
    <button v-if="rows.length > LIMIT" type="button" class="stock-groups__more" @click="expanded = !expanded">
      {{ expanded ? 'Show fewer' : `Show all ${rows.length}` }}
      <v-icon :icon="expanded ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
    </button>
  </UiCard>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import CountryFlag from '@/components/CountryFlag.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { countryName } from '@/countries'
import { verticalColor, verticalIcon } from '@/marketOptions'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'
import ZoneBar from './ZoneBar.vue'
import { ageRows, countText, type AgeSegment, type GroupBy, type GroupRow, type LotStats } from './stockView'

const LIMIT = 6
const BY_ITEMS: { title: string, value: GroupBy }[] = [
  { title: 'Country', value: 'country' },
  { title: 'Supplier', value: 'supplier' },
  { title: 'Vertical', value: 'vertical' },
]

const props = defineProps<{
  stats: LotStats[]
  segments: AgeSegment[]
  active: string | null
  supplierNames?: Record<string, string>
}>()

const emit = defineEmits<{
  pick: [by: GroupBy, key: string]
}>()

const by = defineModel<GroupBy>('by', { required: true })
const byModel = computed({
  get: (): string => by.value,
  set: (value: string) => {
    by.value = BY_ITEMS.find((item) => item.value === value)?.value ?? 'country'
  },
})

const demo = useAdminDemoStore()
const expanded = ref(false)

function keyOf(item: LotStats): string {
  if (by.value === 'country') return item.lot.country
  if (by.value === 'supplier') return item.lot.buyerId
  return item.lot.vertical
}

function titleOf(key: string): string {
  if (by.value === 'country') return countryName(key)
  if (by.value === 'supplier') return props.supplierNames?.[key] ?? demo.account(key)?.name ?? 'Unknown supplier'
  return key
}

const rows = computed((): GroupRow[] => {
  const groups = new Map<string, LotStats[]>()
  for (const item of props.stats) {
    const key = keyOf(item)
    groups.set(key, [...(groups.get(key) ?? []), item])
  }
  return [...groups.entries()]
    .map(([key, list]) => {
      const slices = ageRows(props.segments, list)
      return {
        key,
        title: titleOf(key),
        lots: list.length,
        count: list.reduce((sum, item) => sum + item.count, 0),
        leaving: list.reduce((sum, item) => sum + item.leaving, 0),
        valueCents: slices.reduce((sum, slice) => sum + slice.valueCents, 0),
        slices,
      }
    })
    .sort((left, right) => right.count - left.count)
})

const visible = computed(() => {
  if (expanded.value) return rows.value
  const top = rows.value.slice(0, LIMIT)
  const picked = rows.value.find((row) => row.key === props.active)
  return picked && !top.includes(picked) ? [...top.slice(0, LIMIT - 1), picked] : top
})
</script>

<style scoped>
.stock-groups {
  container-type: inline-size;
}

.stock-groups__head,
.stock-groups__row {
  align-items: center;
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(0, 1fr) minmax(70px, 120px) 76px 96px;
}

.stock-groups__head {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  padding: 0 8px 6px;
}

.stock-groups__head span:nth-child(n + 3) {
  text-align: right;
}

.stock-groups__row {
  background: none;
  border: 0;
  border-radius: 10px;
  border-top: 1px solid var(--lm-lavender);
  color: inherit;
  cursor: pointer;
  font: inherit;
  min-height: 50px;
  padding: 6px 8px;
  text-align: left;
  width: 100%;
}

.stock-groups__row:hover,
.stock-groups__row:focus-visible {
  background: #faf8ff;
  outline: none;
}

.stock-groups__row[aria-pressed='true'] {
  background: #f6f4ff;
  box-shadow: inset 0 0 0 1px var(--lm-primary);
}

.stock-groups__name {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.stock-groups__name > span {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.stock-groups__name b {
  font-size: 13.5px;
  font-weight: 700;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stock-groups__name small {
  color: var(--lm-muted);
  font-size: 12px;
}

.stock-groups__dot {
  background: var(--success-strong);
  border-radius: 50%;
  flex: 0 0 8px;
  height: 8px;
  margin: 0 4px;
}

.stock-groups__count {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
}

.stock-groups__count b {
  font-size: 14px;
  font-variant-numeric: tabular-nums;
}

.stock-groups__leaving {
  color: #b82732;
  font-size: 12px;
  white-space: nowrap;
}

.stock-groups__value {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  text-align: right;
  white-space: nowrap;
}

.stock-groups__empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 8px;
}

.stock-groups__more {
  align-items: center;
  background: none;
  border: 0;
  border-top: 1px solid var(--lm-lavender);
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  justify-content: center;
  padding: 10px;
  width: 100%;
}

@container (max-width: 420px) {
  .stock-groups__head,
  .stock-groups__row {
    gap: 10px;
    grid-template-columns: minmax(0, 1fr) 56px 84px;
  }

  .stock-groups__head-bar,
  .stock-groups__bar {
    display: none;
  }
}
</style>
