<template>
  <header class="sheet-activity__head">
    <p>Changes made by admins, by the account’s team and by the system.</p>
    <UiButton variant="ghost" icon="mdi-arrow-right" :to="`/activity?account=${account.id}`">Open in Activity</UiButton>
  </header>
  <ol v-if="entries.length" class="sheet-activity__list">
    <li v-for="entry in shown" :key="entry.id" :data-actor="entry.actorKind">
      <span class="sheet-activity__icon"><v-icon :icon="CATEGORY_ICON[entry.category]" size="16" /></span>
      <div class="sheet-activity__text">
        <strong>{{ entry.text }}</strong>
        <ul v-if="entry.changes.length" class="sheet-activity__changes">
          <li v-for="change in entry.changes" :key="change.field">
            <span>{{ change.field }}</span>
            <s>{{ change.from }}</s>
            <v-icon icon="mdi-arrow-right" size="13" />
            <b>{{ change.to }}</b>
          </li>
        </ul>
        <small>
          <span :title="stamp(entry.at)">{{ when(entry.at, now) }}</span>
          <span>{{ actorOf(entry) }}</span>
          <span v-if="entry.asAccount" class="sheet-activity__as">as {{ entry.asAccount }}</span>
        </small>
      </div>
    </li>
  </ol>
  <UiEmpty v-else icon="mdi-history" title="Nothing happened yet" text="Every change to this account shows up here as soon as it is made." compact />
  <UiButton v-if="entries.length > shown.length" variant="outline" icon="mdi-chevron-down" class="sheet-activity__more" @click="limit += 30">Show {{ Math.min(30, entries.length - shown.length) }} more</UiButton>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DemoAccount, DemoActivity } from '@/adminDemo'
import { CATEGORY_ICON, when } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { stamp } from '@/dates'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  account: DemoAccount
}>()

const demo = useAdminDemoStore()
const now = useNow()
const limit = ref(30)

const entries = computed(() => demo.world.activity
  .filter((entry) => entry.target?.id === props.account.id)
  .sort((left, right) => right.at - left.at))

const shown = computed(() => entries.value.slice(0, limit.value))

watch(() => props.account.id, () => {
  limit.value = 30
})

function actorOf(entry: DemoActivity): string {
  if (entry.actorKind === 'system') return 'System'
  if (entry.actorKind === 'admin') return `${entry.actor} · admin`
  return entry.actor
}
</script>

<style scoped>
.sheet-activity__head {
  --lm-control-height: 32px;
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: space-between;
}

.sheet-activity__head p {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 0;
}

.sheet-activity__list {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-activity__list > li {
  display: flex;
  gap: 12px;
  padding: 0 0 16px;
  position: relative;
}

.sheet-activity__list > li:not(:last-child)::before {
  background: var(--lm-lavender);
  bottom: 0;
  content: '';
  left: 15px;
  position: absolute;
  top: 34px;
  width: 2px;
}

.sheet-activity__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 32px;
  height: 32px;
  justify-content: center;
}

.sheet-activity__list > li[data-actor='system'] .sheet-activity__icon {
  background: #eeedf8;
  color: #65648a;
}

.sheet-activity__list > li[data-actor='partner'] .sheet-activity__icon,
.sheet-activity__list > li[data-actor='buyer'] .sheet-activity__icon {
  background: var(--success-soft);
  color: var(--success-strong);
}

.sheet-activity__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding-top: 5px;
}

.sheet-activity__text > strong {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.sheet-activity__text > small {
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  gap: 2px 10px;
}

.sheet-activity__as {
  color: var(--yellow-strong);
  font-weight: 600;
}

.sheet-activity__changes {
  display: flex;
  flex-direction: column;
  gap: 2px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-activity__changes li {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 6px;
}

.sheet-activity__changes span {
  color: var(--lm-muted);
}

.sheet-activity__changes s {
  color: var(--lm-muted);
}

.sheet-activity__more {
  align-self: center;
}
</style>
