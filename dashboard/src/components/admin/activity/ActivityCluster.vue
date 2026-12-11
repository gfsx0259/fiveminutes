<template>
  <li class="activity-cluster" :data-category="first.category" :class="{ 'activity-cluster--open': open }">
    <div class="activity-cluster__row">
      <time class="activity-cluster__time" :title="range">{{ timeOf(entries[0].at) }}</time>
      <span class="activity-cluster__icon" :title="category.label"><v-icon :icon="category.icon" size="17" /></span>
      <div class="activity-cluster__body">
        <button type="button" class="activity-cluster__toggle" :aria-expanded="open" @click="open = !open">
          <strong>{{ entries.length }} changes</strong>
          <span class="activity-cluster__what">{{ what }}</span>
          <v-icon :icon="open ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="18" />
        </button>
        <div class="activity-cluster__meta">
          <span class="activity-cluster__actor">
            <v-icon :icon="actorIcon(first.actorKind)" size="14" />
            <span>{{ first.actorKind === 'system' ? 'System' : `by ${first.actor}` }}</span>
          </span>
          <span>{{ category.label }}</span>
        </div>
      </div>
    </div>
    <ul v-if="open" class="activity-cluster__list">
      <ActivityEntry v-for="entry in entries" :key="entry.id" :entry="entry" :fresh="entry.at > freshAfter" />
    </ul>
  </li>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { DemoActivity } from '@/adminDemo'
import ActivityEntry from '@/components/admin/activity/ActivityEntry.vue'
import { actorIcon, categoryView } from '@/components/admin/activity/activityModel'
import { timeOf } from '@/purchases'

const props = defineProps<{
  entries: DemoActivity[]
  freshAfter: number
}>()

const open = ref(false)

const first = computed(() => props.entries[0]!)
const category = computed(() => categoryView(first.value.category))

const range = computed(() => {
  const start = timeOf(props.entries.at(-1)!.at)
  const end = timeOf(first.value.at)
  return start === end ? end : `${start}–${end}`
})

const what = computed(() => {
  const labels = [...new Set(props.entries.map((entry) => entry.target?.label ?? '').filter(Boolean))]
  if (labels.length === 0) return 'similar events in a row'
  if (labels.length <= 2) return labels.join(', ')
  return `${labels.slice(0, 2).join(', ')} and ${labels.length - 2} more`
})
</script>

<style scoped>
.activity-cluster {
  --tile-bg: var(--lm-lavender);
  --tile-fg: var(--lm-primary);
  border-bottom: 1px solid var(--lm-lavender);
  padding: 12px 8px;
}

.activity-cluster:last-child {
  border-bottom: 0;
}

.activity-cluster[data-category='money'] {
  --tile-bg: var(--success-soft);
  --tile-fg: var(--success-strong);
}

.activity-cluster[data-category='security'] {
  --tile-bg: var(--yellow-soft);
  --tile-fg: var(--yellow-strong);
}

.activity-cluster[data-category='integrations'] {
  --tile-bg: #e8efff;
  --tile-fg: #345caa;
}

.activity-cluster__row {
  display: grid;
  gap: 12px;
  grid-template-columns: 44px 34px minmax(0, 1fr);
}

.activity-cluster__time {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-variant-numeric: tabular-nums;
  line-height: 20px;
}

.activity-cluster__icon {
  align-items: center;
  background: var(--tile-bg);
  border-radius: 10px;
  color: var(--tile-fg);
  display: inline-flex;
  height: 34px;
  justify-content: center;
  width: 34px;
}

.activity-cluster__body {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.activity-cluster__toggle {
  align-items: center;
  background: none;
  border: 0;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 14px;
  gap: 8px;
  min-width: 0;
  padding: 0;
  text-align: left;
}

.activity-cluster__toggle strong {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  flex: none;
  font-size: 12.5px;
  padding: 1px 10px;
}

.activity-cluster__what {
  font-weight: 600;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.activity-cluster__toggle .v-icon {
  color: var(--lm-muted);
  flex: none;
}

.activity-cluster__toggle:hover .activity-cluster__what {
  color: var(--lm-primary);
}

.activity-cluster__meta {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 4px 14px;
}

.activity-cluster__actor {
  align-items: center;
  display: inline-flex;
  gap: 5px;
}

.activity-cluster__list {
  border-left: 2px solid var(--lm-lavender);
  list-style: none;
  margin: 8px 0 0 56px;
  padding: 0 0 0 8px;
}

@media (max-width: 600px) {
  .activity-cluster {
    padding: 12px 4px;
  }

  .activity-cluster__row {
    gap: 10px;
    grid-template-columns: 38px 30px minmax(0, 1fr);
  }

  .activity-cluster__icon {
    height: 30px;
    width: 30px;
  }

  .activity-cluster__list {
    margin-left: 0;
  }
}
</style>
