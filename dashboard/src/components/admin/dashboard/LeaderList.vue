<template>
  <div class="leaders">
    <div class="leaders__row leaders__row--head">
      <span>{{ nameTitle }}</span>
      <span class="leaders__num leaders__secondary">{{ secondaryTitle }}</span>
      <span class="leaders__num">{{ primaryTitle }}</span>
    </div>
    <UiEmpty v-if="rows.length === 0" :icon="empty.icon" :title="empty.title" :text="empty.text" compact plain />
    <div v-for="row in rows" :key="row.key" class="leaders__row">
      <span class="leaders__who">
        <span class="leaders__name">
          <AccountLink v-if="row.accountId" :id="row.accountId" class="leaders__link" />
          <RouterLink v-else-if="row.country" class="leaders__country" :to="{ path: '/leads', query: { fc: row.country } }" :title="`Open leads from ${countryName(row.country)}`">
            <CountryPick :code="row.country" label="code" />
            <span class="leaders__country-name">{{ countryName(row.country) }}</span>
          </RouterLink>
          <v-icon
            v-if="row.warning"
            class="leaders__warning"
            :data-tone="row.warning.tone"
            icon="mdi-alert-circle-outline"
            size="16"
            :title="row.warning.text"
            :aria-label="row.warning.text"
            role="img"
          />
        </span>
        <span class="leaders__meter">
          <span class="leaders__bar"><i :style="{ width: `${Math.max(2, row.share * 100)}%` }" /></span>
          <RouterLink v-if="row.badge" class="leaders__badge" :data-tone="row.badge.tone" :to="row.badge.to" :title="row.badge.title">{{ row.badge.text }}</RouterLink>
        </span>
      </span>
      <RouterLink v-if="row.secondaryTo" class="leaders__num leaders__secondary leaders__figure" :to="row.secondaryTo">{{ row.secondary }}</RouterLink>
      <span v-else class="leaders__num leaders__secondary">{{ row.secondary }}</span>
      <RouterLink v-if="row.primaryTo" class="leaders__num leaders__figure leaders__figure--main" :to="row.primaryTo">{{ row.primary }}</RouterLink>
      <b v-else class="leaders__num">{{ row.primary }}</b>
    </div>
  </div>
</template>

<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import CountryPick from '@/components/CountryPick.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { countryName } from '@/countries'

export interface LeaderRow {
  key: string
  accountId: string | null
  country: string | null
  share: number
  primary: string
  secondary: string
  warning: { text: string, tone: 'danger' | 'warning' } | null
  badge?: { text: string, title: string, tone: 'danger' | 'warning' | 'info', to: RouteLocationRaw } | null
  primaryTo?: RouteLocationRaw
  secondaryTo?: RouteLocationRaw
}

defineProps<{
  rows: LeaderRow[]
  nameTitle: string
  secondaryTitle: string
  primaryTitle: string
  empty: { icon: string, title: string, text: string }
}>()
</script>

<style scoped>
.leaders {
  container-type: inline-size;
  display: flex;
  flex-direction: column;
}

.leaders__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  font-size: 13px;
  gap: 10px;
  grid-template-columns: minmax(0, 1fr) 52px 72px;
  min-height: 48px;
  padding: 0 10px;
}

.leaders__row:last-child {
  border-bottom: 0;
}

.leaders__row--head {
  background: var(--lm-lavender);
  border-bottom: 0;
  border-radius: 10px 10px 0 0;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  min-height: 34px;
  white-space: nowrap;
}

.leaders__who {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.leaders__name {
  align-items: center;
  display: flex;
  font-weight: 600;
  gap: 6px;
  min-width: 0;
}

.leaders__link {
  min-width: 0;
}

.leaders__country {
  align-items: center;
  color: inherit;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
  text-decoration: none;
}

.leaders__country :deep(.country-pick) {
  flex: none;
  width: auto;
}

.leaders__country-name {
  color: var(--lm-muted);
  font-weight: 400;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.leaders__country:hover .leaders__country-name {
  color: var(--lm-primary);
  text-decoration: underline;
}

.leaders__warning {
  color: var(--yellow-strong);
  flex: none;
}

.leaders__warning[data-tone='danger'] {
  color: #c42f50;
}

.leaders__badge {
  background: #e8efff;
  border-radius: 999px;
  color: #345caa;
  flex: none;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.2;
  overflow: hidden;
  padding: 2px 8px;
  text-decoration: none;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.leaders__badge[data-tone='danger'] {
  background: #ffe7eb;
  color: #b82732;
}

.leaders__badge[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.leaders__badge:hover {
  text-decoration: underline;
}

.leaders__figure {
  color: inherit;
  text-decoration: none;
}

.leaders__figure--main {
  font-weight: 700;
}

.leaders__figure:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.leaders__meter {
  align-items: center;
  display: flex;
  gap: 8px;
  min-width: 0;
}

.leaders__bar {
  flex: 1 1 0;
  min-width: 24px;
  background: var(--lm-lavender);
  border-radius: 999px;
  height: 4px;
  max-width: 240px;
  overflow: hidden;
}

.leaders__bar i {
  background: linear-gradient(90deg, #8d7bf5, #5b45e8);
  border-radius: 999px;
  display: block;
  height: 100%;
}

.leaders__num {
  font-variant-numeric: tabular-nums;
  text-align: right;
  white-space: nowrap;
}

b.leaders__num {
  font-weight: 700;
}

.leaders__secondary {
  color: var(--lm-muted);
}

.leaders__row--head .leaders__secondary {
  color: inherit;
}

@container (max-width: 300px) {
  .leaders__row {
    grid-template-columns: minmax(0, 1fr) 76px;
  }

  .leaders__secondary {
    display: none;
  }
}
</style>
