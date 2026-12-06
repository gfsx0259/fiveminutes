<template>
  <UiCard title="Age of the stock" :subtitle="subtitle" class="stock-age">
    <template #actions>
      <RouterLink to="/settings" class="stock-age__link">
        Zones and discounts
        <v-icon icon="mdi-arrow-right" size="16" />
      </RouterLink>
    </template>

    <ZoneBar :slices="rows" big />

    <div class="stock-age__table" role="group" aria-label="Leads by age">
      <div class="stock-age__head" aria-hidden="true">
        <span>Zone</span>
        <span>Leads</span>
        <span>Shelf value</span>
      </div>
      <button
        v-for="row in rows"
        :key="row.segment.id"
        type="button"
        class="stock-age__row"
        :class="{ 'stock-age__row--leaving': row.segment.id === LEAVING, 'stock-age__row--empty': row.count === 0 }"
        :aria-pressed="active === row.segment.id"
        :title="active === row.segment.id ? 'Show all lots' : 'Show lots with these leads'"
        @click="emit('pick', row.segment.id)"
      >
        <i class="stock-age__dot" :style="{ background: row.segment.color }" />
        <span class="stock-age__name">
          <b>{{ row.segment.title }} <em>{{ rangeText(row.segment.fromMinutes, row.segment.toMinutes) }}</em></b>
          <small>{{ noteOf(row) }}</small>
        </span>
        <span class="stock-age__count">
          <b>{{ row.count.toLocaleString('en-US') }}</b>
          <small>{{ shareText(row.count, total) }}</small>
        </span>
        <span class="stock-age__value">{{ row.segment.onShelf ? dollars(row.valueCents / 100) : '—' }}</span>
      </button>
    </div>
  </UiCard>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import UiCard from '@/components/ui/UiCard.vue'
import { dollars } from '@/money'
import ZoneBar from './ZoneBar.vue'
import { LEAVING, minutesText, rangeText, shareText, type SegmentSlice } from './stockView'

const props = defineProps<{
  rows: SegmentSlice[]
  horizonMinutes: number
  active: string | null
}>()

const emit = defineEmits<{
  pick: [segmentId: string]
}>()

const total = computed(() => props.rows.reduce((sum, row) => sum + row.count, 0))
const subtitle = computed(() => `Leads get cheaper with age and leave stock at ${minutesText(props.horizonMinutes)}.`)

function noteOf(row: SegmentSlice): string {
  if (!row.segment.onShelf) return 'Not on the shelf yet, day orders only'
  const price = row.segment.discountPercent ? `${row.segment.discountPercent}% off base price` : 'Base price'
  if (row.segment.id === LEAVING) return `${price}, leave stock within ${minutesText(row.segment.toMinutes - row.segment.fromMinutes)}`
  return price
}
</script>

<style scoped>
.stock-age {
  container-type: inline-size;
}

.stock-age__link {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 13px;
  font-weight: 600;
  gap: 2px;
  text-decoration: none;
  white-space: nowrap;
}

.stock-age__link:hover {
  text-decoration: underline;
}

.stock-age__table {
  display: flex;
  flex-direction: column;
  margin-top: 14px;
}

.stock-age__head,
.stock-age__row {
  align-items: center;
  display: grid;
  gap: 12px;
  grid-template-columns: 10px minmax(0, 1fr) 76px 96px;
}

.stock-age__head {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  padding: 0 8px 6px;
}

.stock-age__head span:first-child {
  grid-column: 1 / 3;
}

.stock-age__head span:not(:first-child) {
  text-align: right;
}

.stock-age__row {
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
}

.stock-age__row:hover,
.stock-age__row:focus-visible {
  background: #faf8ff;
  outline: none;
}

.stock-age__row[aria-pressed='true'] {
  background: #f6f4ff;
  box-shadow: inset 0 0 0 1px var(--lm-primary);
}

.stock-age__row--leaving {
  background: #fff7f8;
}

.stock-age__row--empty {
  opacity: 0.6;
}

.stock-age__dot {
  border-radius: 50%;
  height: 10px;
  width: 10px;
}

.stock-age__name {
  display: flex;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.stock-age__name b {
  font-size: 13.5px;
  font-weight: 700;
}

.stock-age__name em {
  color: var(--lm-muted);
  font-style: normal;
  font-weight: 500;
  margin-left: 4px;
  white-space: nowrap;
}

.stock-age__name small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stock-age__row--leaving .stock-age__name small {
  color: #b82732;
}

.stock-age__count {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
}

.stock-age__count b {
  font-size: 14px;
  font-variant-numeric: tabular-nums;
}

.stock-age__count small {
  color: var(--lm-muted);
  font-size: 12px;
}

.stock-age__value {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  text-align: right;
  white-space: nowrap;
}

@container (max-width: 420px) {
  .stock-age__head,
  .stock-age__row {
    gap: 10px;
    grid-template-columns: 10px minmax(0, 1fr) 56px 84px;
  }

  .stock-age__name small {
    white-space: normal;
  }
}
</style>
