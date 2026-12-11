<template>
  <UiEmpty
    v-if="entries.length === 0"
    icon="mdi-history"
    :title="mine ? 'Nothing on your companies yet' : 'Nothing happened yet'"
    :text="mine ? 'Changes to the companies you manage show up here.' : 'Changes to companies, money and settings show up here as they happen.'"
    compact
    plain
  />
  <ul v-else class="latest">
    <li v-for="entry in entries" :key="entry.id" class="latest__row">
      <span class="latest__tile" :data-category="entry.category" :title="CATEGORY[entry.category].title">
        <v-icon :icon="CATEGORY[entry.category].icon" size="16" />
      </span>
      <span class="latest__body">
        <span class="latest__text" :title="entry.text">{{ entry.text }}</span>
        <span class="latest__meta">
          <AccountLink v-if="entry.target?.kind === 'account'" :id="entry.target.id" class="latest__target" />
          <RouterLink v-else-if="entry.target" class="latest__target latest__target--plain" :to="entry.target.path">{{ entry.target.label }}</RouterLink>
          <span v-if="entry.target" class="latest__dot">·</span>
          <span class="latest__actor">{{ actorOf(entry) }}</span>
        </span>
      </span>
      <time class="latest__time" :datetime="new Date(entry.at).toISOString()" :title="stamp(entry.at, now)">{{ agoOf(entry.at, now) }}</time>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import type { ActivityCategory, DemoActivity } from '@/adminDemo'
import { stamp } from '@/dates'
import { agoOf } from '@/components/admin/dashboard/marketMetrics'

const CATEGORY: Record<ActivityCategory, { icon: string, title: string }> = {
  money: { icon: 'mdi-cash', title: 'Money' },
  accounts: { icon: 'mdi-account-outline', title: 'Accounts' },
  marketplace: { icon: 'mdi-storefront-outline', title: 'Marketplace' },
  settings: { icon: 'mdi-cog-outline', title: 'Settings' },
  security: { icon: 'mdi-shield-key-outline', title: 'Security' },
  integrations: { icon: 'mdi-lan-connect', title: 'Integrations' },
}

withDefaults(defineProps<{
  entries: DemoActivity[]
  now: number
  mine?: boolean
}>(), {
  mine: false,
})

function actorOf(entry: DemoActivity): string {
  if (entry.actorKind === 'system') return 'System'
  return entry.asAccount ? `${entry.actor} as ${entry.asAccount}` : entry.actor
}
</script>

<style scoped>
.latest {
  container-type: inline-size;
  list-style: none;
  margin: 0;
  padding: 0;
}

.latest__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  gap: 12px;
  grid-template-columns: 32px minmax(0, 1fr) auto;
  min-height: 54px;
  padding: 6px 8px;
}

.latest__row:last-child {
  border-bottom: 0;
}

.latest__tile {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 9px;
  color: var(--lm-primary);
  display: inline-flex;
  height: 32px;
  justify-content: center;
  width: 32px;
}

.latest__tile[data-category='money'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.latest__tile[data-category='security'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.latest__tile[data-category='integrations'] {
  background: #e8efff;
  color: #345caa;
}

.latest__body {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.latest__text {
  color: var(--lm-foreground);
  font-size: 13px;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.latest__meta {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  gap: 6px;
  min-width: 0;
}

.latest__target {
  flex: 0 1 auto;
  font-size: 12px;
  min-width: 0;
}

.latest__target--plain {
  color: var(--lm-foreground);
  overflow: hidden;
  text-decoration: none;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.latest__target--plain:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.latest__dot {
  flex: none;
}

.latest__actor {
  flex: 1 1 0;
  min-width: 40px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.latest__time {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

@container (max-width: 420px) {
  .latest__row {
    align-items: start;
    gap: 10px;
    grid-template-columns: 32px minmax(0, 1fr);
  }

  .latest__text {
    white-space: normal;
  }

  .latest__time {
    grid-column: 2;
    margin-top: -4px;
  }
}
</style>
