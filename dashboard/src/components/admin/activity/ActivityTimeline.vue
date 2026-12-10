<template>
  <div class="activity-timeline">
    <slot v-if="entries.length === 0" name="empty" />
    <template v-else>
      <section v-for="group in days" :key="group.title" class="activity-timeline__day">
        <h3>
          <span>{{ group.title }}</span>
          <small>{{ countText(group.total, 'event', 'events') }}</small>
        </h3>
        <ul class="activity-timeline__list">
          <template v-for="block in group.blocks" :key="block.kind === 'single' ? block.entry.id : block.id">
            <ActivityEntry v-if="block.kind === 'single'" :entry="block.entry" :fresh="block.entry.at > freshAfter" />
            <ActivityCluster v-else :entries="block.entries" :fresh-after="freshAfter" />
          </template>
        </ul>
      </section>
      <div v-if="hidden > 0" class="activity-timeline__more">
        <UiButton variant="outline" icon="mdi-chevron-down" @click="limit += STEP">Show more · {{ hidden.toLocaleString('en-US') }} left</UiButton>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DemoActivity } from '@/adminDemo'
import ActivityCluster from '@/components/admin/activity/ActivityCluster.vue'
import ActivityEntry from '@/components/admin/activity/ActivityEntry.vue'
import { blocksOf, type ActivityBlock } from '@/components/admin/activity/activityModel'
import { countText } from '@/components/admin/ledger/ledgerModel'
import UiButton from '@/components/ui/UiButton.vue'
import { dayTitle } from '@/dates'

const STEP = 60

const props = defineProps<{
  entries: DemoActivity[]
  now: number
  freshAfter: number
  resetKey: string
}>()

const limit = ref(STEP)

const totals = computed(() => {
  const counts = new Map<string, number>()
  for (const entry of props.entries) {
    const title = dayTitle(entry.at, props.now)
    counts.set(title, (counts.get(title) ?? 0) + 1)
  }
  return counts
})

const days = computed(() => {
  const groups: { title: string, total: number, entries: DemoActivity[], blocks: ActivityBlock[] }[] = []
  for (const entry of props.entries.slice(0, limit.value)) {
    const title = dayTitle(entry.at, props.now)
    const last = groups.at(-1)
    if (last && last.title === title) last.entries.push(entry)
    else groups.push({ title, total: totals.value.get(title) ?? 0, entries: [entry], blocks: [] })
  }
  for (const group of groups) group.blocks = blocksOf(group.entries)
  return groups
})

const hidden = computed(() => Math.max(0, props.entries.length - limit.value))

watch(() => props.resetKey, () => {
  limit.value = STEP
})
</script>

<style scoped>
.activity-timeline__day + .activity-timeline__day {
  margin-top: 10px;
}

.activity-timeline__day h3 {
  align-items: baseline;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  font-weight: 700;
  gap: 8px;
  letter-spacing: 0.03em;
  margin: 6px 0 4px;
  text-transform: uppercase;
}

.activity-timeline__day h3 small {
  font-size: 11.5px;
  font-weight: 500;
  letter-spacing: 0;
  text-transform: none;
}

.activity-timeline__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.activity-timeline__more {
  display: flex;
  justify-content: center;
  margin-top: 14px;
}
</style>
