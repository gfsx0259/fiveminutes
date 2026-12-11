<template>
  <li class="activity-entry" :data-category="entry.category" :class="{ 'activity-entry--new': fresh }">
    <time class="activity-entry__time" :datetime="new Date(entry.at).toISOString()" :title="stamp(entry.at)">{{ timeOf(entry.at) }}</time>
    <span class="activity-entry__icon" :title="category.label"><v-icon :icon="category.icon" size="17" /></span>
    <div class="activity-entry__body">
      <p class="activity-entry__text">{{ entry.text }}<span v-if="fresh" class="activity-entry__new">New</span></p>
      <div class="activity-entry__meta">
        <template v-if="entry.target">
          <AccountLink v-if="entry.target.kind === 'account'" :id="entry.target.id" class="activity-entry__target" />
          <RouterLink v-else :to="entry.target.path" class="activity-entry__target activity-entry__page">
            <v-icon :icon="targetIcon(entry.target)" size="14" />
            <span>{{ entry.target.label }}</span>
          </RouterLink>
        </template>
        <span class="activity-entry__actor" :data-kind="entry.actorKind" :title="actorTitle(entry.actorKind)">
          <v-icon :icon="actorIcon(entry.actorKind)" size="14" />
          <span>{{ entry.actorKind === 'system' ? 'System' : `by ${entry.actor}` }}</span>
        </span>
        <span v-if="entry.asAccount && !entry.text.includes(entry.asAccount)" class="activity-entry__as" title="Done while signed in as the account owner">
          <v-icon icon="mdi-incognito" size="13" />
          <span>as {{ entry.asAccount }}</span>
        </span>
        <span v-if="entry.ip" class="activity-entry__ip">IP {{ entry.ip }}</span>
        <RouterLink v-if="extraLink" :to="extraLink.to" class="activity-entry__more">
          <v-icon :icon="extraLink.icon" size="13" />{{ extraLink.label }}
        </RouterLink>
        <RouterLink v-if="ledgerLink" :to="ledgerLink" class="activity-entry__more">
          Transactions<v-icon icon="mdi-arrow-right" size="13" />
        </RouterLink>
      </div>
      <ul v-if="entry.changes.length" class="activity-entry__changes">
        <li v-for="change in entry.changes" :key="change.field">
          <span class="activity-entry__field">{{ change.field }}</span>
          <s class="activity-entry__from">{{ change.from }}</s>
          <v-icon icon="mdi-arrow-right" size="14" class="activity-entry__arrow" />
          <strong class="activity-entry__to">{{ change.to }}</strong>
        </li>
      </ul>
    </div>
  </li>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { DemoActivity } from '@/adminDemo'
import AccountLink from '@/components/admin/AccountLink.vue'
import { actorIcon, actorTitle, categoryView, extraLinkOf, targetIcon } from '@/components/admin/activity/activityModel'
import { stamp } from '@/dates'
import { timeOf } from '@/purchases'

const props = defineProps<{
  entry: DemoActivity
  fresh: boolean
}>()

const category = computed(() => categoryView(props.entry.category))
const extraLink = computed(() => extraLinkOf(props.entry))

const ledgerLink = computed(() => {
  const target = props.entry.target
  if (props.entry.category !== 'money' || target?.kind !== 'account') return null
  return { path: '/ledger', query: { account: target.id } }
})
</script>

<style scoped>
.activity-entry {
  --tile-bg: var(--lm-lavender);
  --tile-fg: var(--lm-primary);
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  gap: 12px;
  grid-template-columns: 44px 34px minmax(0, 1fr);
  padding: 12px 8px;
  position: relative;
}

.activity-entry:last-child {
  border-bottom: 0;
}

.activity-entry--new {
  background: #f8f7ff;
  border-radius: 12px;
  box-shadow: inset 3px 0 0 var(--lm-primary);
}

.activity-entry[data-category='money'] {
  --tile-bg: var(--success-soft);
  --tile-fg: var(--success-strong);
}

.activity-entry[data-category='security'] {
  --tile-bg: var(--yellow-soft);
  --tile-fg: var(--yellow-strong);
}

.activity-entry[data-category='integrations'] {
  --tile-bg: #e8efff;
  --tile-fg: #345caa;
}

.activity-entry__icon {
  align-items: center;
  background: var(--tile-bg);
  border-radius: 10px;
  color: var(--tile-fg);
  display: inline-flex;
  height: 34px;
  justify-content: center;
  width: 34px;
}

.activity-entry__body {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.activity-entry__text {
  color: var(--lm-foreground);
  font-size: 14px;
  font-weight: 600;
  line-height: 1.4;
  margin: 0;
  overflow-wrap: anywhere;
}

.activity-entry__meta {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 4px 14px;
  min-width: 0;
}

.activity-entry__target {
  font-size: 13px;
  font-weight: 600;
  max-width: 100%;
}

.activity-entry__page {
  align-items: center;
  color: var(--lm-foreground);
  display: inline-flex;
  gap: 5px;
  min-width: 0;
  text-decoration: none;
}

.activity-entry__page:hover span {
  color: var(--lm-primary);
  text-decoration: underline;
}

.activity-entry__page .v-icon {
  color: var(--lm-muted);
}

.activity-entry__actor,
.activity-entry__as {
  align-items: center;
  display: inline-flex;
  gap: 5px;
  max-width: 100%;
  min-width: 0;
}

.activity-entry__actor span,
.activity-entry__as span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.activity-entry__actor[data-kind='admin'] {
  color: var(--lm-primary-deep);
}

.activity-entry__as {
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  font-size: 12px;
  font-weight: 600;
  padding: 1px 8px 1px 6px;
}

.activity-entry__ip {
  font-variant-numeric: tabular-nums;
}

.activity-entry__more {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-weight: 600;
  gap: 2px;
  text-decoration: none;
}

.activity-entry__more:hover {
  text-decoration: underline;
}

.activity-entry__changes {
  display: flex;
  flex-direction: column;
  gap: 4px;
  list-style: none;
  margin: 2px 0 0;
  padding: 0;
}

.activity-entry__changes li {
  align-items: center;
  background: #f8f7ff;
  border: 1px solid var(--lm-lavender);
  border-radius: 9px;
  display: inline-flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 4px 8px;
  max-width: 100%;
  padding: 4px 10px;
  width: fit-content;
}

.activity-entry__field {
  color: var(--lm-muted);
}

.activity-entry__field::after {
  content: ':';
}

.activity-entry__from {
  color: #8e8aae;
  text-decoration-color: #b9b5d6;
}

.activity-entry__arrow {
  color: var(--lm-muted);
}

.activity-entry__to {
  color: var(--lm-foreground);
  font-weight: 700;
}

.activity-entry__time {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-variant-numeric: tabular-nums;
  line-height: 20px;
  white-space: nowrap;
}

.activity-entry__new {
  background: var(--lm-primary);
  border-radius: 999px;
  color: #fff;
  display: inline-block;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.02em;
  line-height: 16px;
  margin-left: 8px;
  padding: 0 7px;
  vertical-align: 1px;
}

@media (max-width: 600px) {
  .activity-entry {
    gap: 10px;
    grid-template-columns: 38px 30px minmax(0, 1fr);
    padding: 12px 4px;
  }

  .activity-entry__icon {
    height: 30px;
    width: 30px;
  }

  .activity-entry__text {
    font-size: 13.5px;
  }
}
</style>
