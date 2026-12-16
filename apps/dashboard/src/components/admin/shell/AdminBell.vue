<template>
  <v-menu v-model="open" :close-on-content-click="false" location="bottom end" offset="8" @after-leave="restoreFocus">
    <template #activator="{ props: menuProps }">
      <button
        v-bind="menuProps"
        ref="button"
        type="button"
        class="lm-bell"
        :aria-label="unread ? `Notifications, ${unread} need you` : 'Notifications'"
        title="Notifications"
      >
        <v-icon icon="mdi-bell-outline" size="20" />
        <span v-if="unread" class="lm-bell__badge">{{ unread > 9 ? '9+' : unread }}</span>
      </button>
    </template>
    <div class="lm-bell__panel" role="dialog" aria-label="Notifications" @keydown.esc="open = false">
      <header class="lm-bell__head">
        <strong>New tasks</strong>
        <button v-if="unread" type="button" class="lm-bell__read" @click="markRead">Mark all read</button>
      </header>
      <div class="lm-bell__body">
      <UiEmpty v-if="items.length === 0" icon="mdi-bell-check-outline" title="No new tasks" text="When a problem is given to you, it shows up here." compact plain />
      <ul v-else class="lm-bell__list">
        <li v-for="item in items" :key="item.id">
          <button type="button" class="lm-bell__item" :class="{ 'lm-bell__item--new': !read.has(item.id) }" @click="go(item.to)">
            <span class="lm-bell__icon" :data-tone="TONE[item.severity]"><v-icon :icon="item.icon" size="17" /></span>
            <span class="lm-bell__text">
              <strong>{{ item.title }}</strong>
              <span class="lm-bell__names">{{ item.text }}</span>
              <span class="lm-bell__meta"><em>{{ item.action }} →</em></span>
            </span>
          </button>
        </li>
      </ul>
      <section v-if="recent.length" class="lm-bell__recent" aria-label="Latest activity">
        <p class="lm-bell__label">Latest activity</p>
        <button v-for="entry in recent" :key="entry.id" type="button" class="lm-bell__log" @click="go(entry.target?.path ?? '/activity')">
          <v-icon :icon="CATEGORY_ICON[entry.category]" size="15" />
          <span class="lm-bell__log-text">{{ entry.text }}</span>
          <small>{{ agoOf(entry.at, now) }}</small>
        </button>
      </section>
      </div>
      <footer class="lm-bell__foot">
        <button type="button" @click="go('/tasks')">All tasks</button>
        <button type="button" @click="go('/activity')">Open Activity</button>
      </footer>
    </div>
  </v-menu>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { CATEGORY_ICON } from '@/components/admin/accounts/accountFacts'
import { useAdminBell } from '@/components/admin/shell/adminBell'
import { agoOf } from '@/components/admin/dashboard/marketMetrics'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { useDeskStore } from '@/stores/desk'

const REFRESH_MS = 60_000
const TONE = { danger: 'danger', warning: 'warning' } as const

const router = useRouter()
const desk = useDeskStore()
const { items, recent, unread, read, markRead } = useAdminBell(computed(() => true))

const open = ref(false)
const button = ref<HTMLButtonElement | null>(null)
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

watch(open, (value, before) => {
  if (value) now.value = Date.now()
  if (!value && before) markRead()
})

function go(to: RouteLocationRaw): void {
  open.value = false
  void router.push(to)
}

function restoreFocus(): void {
  void nextTick(() => button.value?.focus())
}

function refreshVisible(): void {
  if (document.visibilityState === 'visible') desk.refresh()
}

onMounted(() => {
  desk.refresh()
  clock = setInterval(refreshVisible, REFRESH_MS)
  document.addEventListener('visibilitychange', refreshVisible)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
  document.removeEventListener('visibilitychange', refreshVisible)
})
</script>

<style scoped>
.lm-bell {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 11px;
  color: #303861;
  cursor: pointer;
  display: inline-flex;
  height: 40px;
  justify-content: center;
  position: relative;
  width: 40px;
}

.lm-bell:hover {
  color: var(--lm-primary);
}

.lm-bell:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.lm-bell__badge {
  align-items: center;
  background: #e0436a;
  border: 2px solid #fff;
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 10px;
  font-weight: 700;
  height: 19px;
  justify-content: center;
  min-width: 19px;
  padding: 0 4px;
  position: absolute;
  right: 0;
  top: 0;
}

.lm-bell__panel {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: 0 14px 34px #2720642b, var(--lm-shadow);
  display: flex;
  flex-direction: column;
  max-height: min(600px, 80vh);
  max-width: calc(100vw - 24px);
  overflow: hidden;
  width: 400px;
}

.lm-bell__body {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
}

.lm-bell__head {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  justify-content: space-between;
  padding: 14px 16px 10px;
}

.lm-bell__head strong {
  font-size: 15px;
}

.lm-bell__read {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
}

.lm-bell__list {
  list-style: none;
  margin: 0;
  padding: 6px;
}

.lm-bell__item {
  align-items: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 12px;
  padding: 10px;
  text-align: left;
  width: 100%;
}

.lm-bell__item:hover {
  background: #f6f4ff;
}

.lm-bell__item--new {
  background: #faf9ff;
  padding-right: 26px;
  position: relative;
}

.lm-bell__item--new::after {
  background: var(--lm-primary);
  border-radius: 50%;
  content: '';
  height: 7px;
  position: absolute;
  right: 12px;
  top: 16px;
  width: 7px;
}

.lm-bell__icon {
  align-items: center;
  background: #e8efff;
  border-radius: 10px;
  color: #345caa;
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.lm-bell__icon[data-tone='danger'] {
  background: #ffe7eb;
  color: #c42f50;
}

.lm-bell__icon[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.lm-bell__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.lm-bell__text strong {
  font-size: 13.5px;
}

.lm-bell__names {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
}

.lm-bell__meta em {
  color: var(--lm-primary-deep);
  font-size: 12px;
  font-style: normal;
  font-weight: 700;
}

.lm-bell__recent {
  border-top: 1px solid var(--lm-lavender);
  padding: 8px 6px 4px;
}

.lm-bell__label {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  margin: 2px 10px 4px;
  text-transform: uppercase;
}

.lm-bell__log {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 12.5px;
  gap: 8px;
  padding: 6px 10px;
  text-align: left;
  width: 100%;
}

.lm-bell__log:hover {
  background: #f6f4ff;
}

.lm-bell__log-text {
  color: var(--lm-foreground);
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lm-bell__log small {
  color: #8f8db8;
  flex-shrink: 0;
  font-size: 11.5px;
}

.lm-bell__foot {
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  gap: 4px;
  padding: 8px;
}

.lm-bell__foot button {
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  padding: 8px;
  width: 100%;
}

.lm-bell__foot button:hover {
  background: #f6f4ff;
}
</style>
