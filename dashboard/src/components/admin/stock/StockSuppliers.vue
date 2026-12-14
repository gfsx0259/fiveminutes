<template>
  <UiCard title="Supplier quality" :subtitle="`Share of a supplier's leads in stock older than ${minutesText(oldFrom)}. The higher the share, the more of their traffic nobody buys.`" class="stock-quality">
    <UiEmpty
      v-if="rows.length === 0"
      icon="mdi-medal-outline"
      title="No leads in stock"
      text="Supplier quality shows up once leads sit on the shelf."
      compact
      plain
    />
    <ul v-else class="stock-quality__list">
      <li v-for="row in visible" :key="row.id" class="stock-quality__row" :data-level="levelOf(row.share)">
        <AccountLink :id="row.id" class="stock-quality__name" />
        <span class="stock-quality__bar" aria-hidden="true"><i :style="{ width: `${Math.max(2, row.share * 100)}%` }" /></span>
        <b class="stock-quality__share">{{ shareText(row.old, row.total) }}</b>
        <small class="stock-quality__count">{{ row.old.toLocaleString('en-US') }} of {{ row.total.toLocaleString('en-US') }}</small>
      </li>
    </ul>
    <button v-if="rows.length > LIMIT" type="button" class="stock-quality__more" @click="expanded = !expanded">
      {{ expanded ? 'Show fewer' : `Show all ${rows.length}` }}
      <v-icon :icon="expanded ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
    </button>
  </UiCard>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import AccountLink from '@/components/admin/AccountLink.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { minutesText, shareText, type SupplierQuality } from './stockView'

const LIMIT = 6

const props = defineProps<{
  rows: SupplierQuality[]
  oldFrom: number
}>()

const expanded = ref(false)
const visible = computed(() => (expanded.value ? props.rows : props.rows.slice(0, LIMIT)))

function levelOf(share: number): 'good' | 'mid' | 'bad' {
  if (share >= 0.4) return 'bad'
  if (share >= 0.2) return 'mid'
  return 'good'
}
</script>

<style scoped>
.stock-quality__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.stock-quality__row {
  font-size: 14px;
  --level: var(--success-strong);
  align-items: center;
  display: grid;
  gap: 2px 12px;
  grid-template-columns: minmax(0, 1fr) 90px 44px 86px;
  padding: 7px 0;
}

.stock-quality__row[data-level='mid'] {
  --level: var(--yellow-strong);
}

.stock-quality__row[data-level='bad'] {
  --level: #c42f50;
}

.stock-quality__bar {
  background: var(--lm-lavender);
  border-radius: 999px;
  display: block;
  height: 6px;
  overflow: hidden;
}

.stock-quality__bar i {
  background: var(--level);
  border-radius: 999px;
  display: block;
  height: 100%;
}

.stock-quality__share {
  color: var(--level);
  font-variant-numeric: tabular-nums;
  text-align: right;
}

.stock-quality__count {
  color: var(--lm-muted);
  font-size: 12px;
  text-align: right;
  white-space: nowrap;
}

.stock-quality__more {
  align-items: center;
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  margin-top: 8px;
  padding: 4px 0;
}

@media (max-width: 600px) {
  .stock-quality__row {
    grid-template-columns: minmax(0, 1fr) 44px 80px;
  }

  .stock-quality__bar {
    grid-column: 1 / -1;
    grid-row: 2;
  }
}
</style>
