<template>
  <section class="attention" aria-labelledby="attention-title">
    <header class="attention__head">
      <span class="attention__icon" :data-severity="items.length ? items[0].severity : 'clear'">
        <v-icon :icon="items.length ? 'mdi-bell-ring-outline' : 'mdi-check-circle-outline'" size="18" />
      </span>
      <div class="attention__text">
        <h2 id="attention-title">Needs your attention</h2>
        <p>{{ subtitle }}</p>
      </div>
      <div v-if="items.length" class="attention__counts">
        <span v-if="urgent" class="attention__count" data-severity="danger">{{ urgent }} urgent</span>
        <span v-if="items.length - urgent" class="attention__count" data-severity="warning">{{ items.length - urgent }} to check</span>
      </div>
    </header>

    <div v-if="items.length || loading" class="attention__frame">
      <ul class="attention__list">
        <li v-for="item in shown" :key="item.key" class="attention-item" :data-severity="item.severity">
          <div class="attention-item__grid">
            <span class="attention-item__tile"><v-icon :icon="item.icon" size="20" /></span>
            <strong class="attention-item__title">{{ item.title }}</strong>
            <UiButton class="attention-item__action" variant="outline" :to="item.action.to">
              {{ item.action.label }}
              <v-icon icon="mdi-arrow-right" size="16" class="attention-item__arrow" />
            </UiButton>
            <div class="attention-item__entries">
              <span v-for="entry in item.entries" :key="entry.key" class="attention-item__entry">
                <AccountLink v-if="entry.accountId" :id="entry.accountId" class="attention-item__who" />
                <RouterLink v-else-if="entry.to" :to="entry.to" class="attention-item__who attention-item__who--plain attention-item__who--link" :title="entry.label">
                  <i v-if="entry.role" class="attention-item__dot" :data-role="entry.role" aria-hidden="true" />
                  <span class="attention-item__label">{{ entry.label }}</span>
                </RouterLink>
                <span v-else-if="entry.country" class="attention-item__who attention-item__who--plain">
                  <CountryPick :code="entry.country" label="code" />
                  <span>{{ entry.label }}</span>
                </span>
                <span v-else class="attention-item__who attention-item__who--plain" :title="entry.label">
                  <i v-if="entry.role" class="attention-item__dot" :data-role="entry.role" aria-hidden="true" />
                  <span class="attention-item__label">{{ entry.label }}</span>
                </span>
                <span class="attention-item__detail">{{ entry.detail }}</span>
              </span>
              <RouterLink v-if="item.more > 0" :to="item.action.to" class="attention-item__more">+{{ item.more }} more</RouterLink>
            </div>
            <p class="attention-item__note">{{ item.note }}</p>
          </div>
        </li>
        <li v-if="loading" class="attention-item attention-item--loading" aria-hidden="true">
          <div class="attention-item__grid">
            <UiSkeleton class="attention-item__tile" width="40px" height="40px" radius="12px" />
            <UiSkeleton class="attention-item__title" width="55%" height="16px" />
            <div class="attention-item__entries"><UiSkeleton width="80%" /></div>
          </div>
        </li>
      </ul>
      <button v-if="items.length > LIMIT" type="button" class="attention__toggle" :aria-expanded="expanded" @click="expanded = !expanded">
        {{ expanded ? 'Show fewer' : `Show all ${items.length}` }}
        <v-icon :icon="expanded ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
      </button>
    </div>

    <div v-else class="attention__clear">
      <strong>All clear</strong>
      <span>{{ mine ? 'Nothing waits on your companies: no approvals, low balances, failing CRMs, stopped companies or stuck pipeline cards.' : 'No waiting approvals or money requests, low balances, failing CRMs, stopped companies, stuck pipeline cards, aging stock or old invitations.' }}</span>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import CountryPick from '@/components/CountryPick.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import type { AttentionItem } from '@/components/admin/dashboard/attention'

const props = withDefaults(defineProps<{
  items: AttentionItem[]
  loading?: boolean
  mine?: boolean
}>(), {
  loading: false,
  mine: false,
})

const LIMIT = 6
const expanded = ref(false)
const shown = computed(() => (expanded.value ? props.items : props.items.slice(0, LIMIT)))

const urgent = computed(() => props.items.filter((item) => item.severity === 'danger').length)

const subtitle = computed(() => {
  if (props.items.length === 0) return props.loading ? 'Checking accounts, money and integrations…' : props.mine ? 'Nothing needs you on your companies' : 'Nothing needs you right now'
  const scope = props.mine ? 'Your companies only. ' : ''
  return `${scope}Most urgent first. Each item opens the place where you fix it.`
})
</script>

<style scoped>
.attention {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  margin-bottom: 16px;
  padding: 16px;
}

.attention__head {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.attention__icon {
  align-items: center;
  background: #ffe7eb;
  border-radius: 10px;
  color: #c42f50;
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.attention__icon[data-severity='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.attention__icon[data-severity='info'] {
  background: #e8efff;
  color: #345caa;
}

.attention__icon[data-severity='clear'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.attention__text {
  flex: 1 1 220px;
  min-width: 0;
}

.attention__text h2 {
  color: #101024;
  font-size: 16px;
  font-weight: 700;
  letter-spacing: -0.3px;
  margin: 0;
}

.attention__text p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.attention__counts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.attention__count {
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  padding: 4px 10px;
  white-space: nowrap;
}

.attention__count[data-severity='danger'] {
  background: #ffe7eb;
  color: #b82732;
}

.attention__count[data-severity='warning'] {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
}

.attention__frame {
  container-type: inline-size;
  margin-top: 14px;
}

.attention__list {
  display: grid;
  gap: 10px;
  grid-template-columns: minmax(0, 1fr);
  list-style: none;
  margin: 0;
  padding: 0;
}

@container (min-width: 860px) {
  .attention__list {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.attention-item {
  --tile-bg: #e8efff;
  --tile-fg: #345caa;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  container-type: inline-size;
  min-width: 0;
  padding: 12px 14px;
}

.attention-item[data-severity='danger'] {
  --tile-bg: #ffe7eb;
  --tile-fg: #c42f50;
  background: #fffafb;
  border-color: color-mix(in srgb, #c42f50 28%, var(--lm-border));
}

.attention-item[data-severity='warning'] {
  --tile-bg: var(--yellow-soft);
  --tile-fg: var(--yellow-strong);
}

.attention-item__grid {
  align-items: center;
  column-gap: 12px;
  display: grid;
  grid-template-areas:
    'tile title action'
    'tile entries entries'
    'tile note note';
  grid-template-columns: 40px minmax(0, 1fr) auto;
  grid-template-rows: auto auto auto;
  row-gap: 6px;
}

.attention-item__tile {
  align-items: center;
  align-self: start;
  background: var(--tile-bg);
  border-radius: 12px;
  color: var(--tile-fg);
  display: inline-flex;
  grid-area: tile;
  height: 40px;
  justify-content: center;
  width: 40px;
}

.attention-item__title {
  color: var(--lm-foreground);
  font-size: 14px;
  font-weight: 700;
  grid-area: title;
  letter-spacing: -0.1px;
  line-height: 1.3;
  min-width: 0;
}

.attention-item__action {
  grid-area: action;
  height: 34px !important;
  justify-self: end;
}

.attention-item__arrow {
  margin-left: 4px;
}

.attention-item__entries {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  grid-area: entries;
  min-width: 0;
}

.attention-item__entry {
  align-items: center;
  background: #f7f6ff;
  border: 1px solid var(--lm-lavender);
  border-radius: 8px;
  display: inline-flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 0 6px;
  line-height: 1.3;
  max-width: 100%;
  min-width: 0;
  padding: 3px 8px;
}

.attention-item__who {
  flex: 0 1 auto;
  font-weight: 600;
  min-width: 0;
}

.attention-item__who--plain {
  align-items: center;
  display: inline-flex;
  gap: 6px;
}

.attention-item__who--plain :deep(.country-pick) {
  flex: none;
  width: auto;
}

.attention-item__label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.attention-item__dot {
  border-radius: 50%;
  flex: none;
  height: 8px;
  width: 8px;
}

.attention-item__dot[data-role='partner'] {
  background: var(--lm-primary);
}

.attention-item__dot[data-role='buyer'] {
  background: var(--success-strong);
}

.attention-item__detail {
  color: var(--lm-muted);
  flex: 0 1 auto;
  font-variant-numeric: tabular-nums;
  min-width: 0;
}

.attention-item__more {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-weight: 600;
  padding: 0 2px;
  text-decoration: none;
  white-space: nowrap;
}

.attention-item__more:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.attention-item__who--link {
  color: var(--lm-foreground);
  text-decoration: none;
}

.attention-item__who--link:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.attention__toggle {
  align-items: center;
  background: none;
  border: 0;
  color: var(--lm-primary);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  margin-top: 12px;
  padding: 4px 2px;
}

.attention__toggle:hover {
  text-decoration: underline;
}

.attention-item__note {
  color: var(--lm-muted);
  font-size: 12px;
  grid-area: note;
  line-height: 1.4;
  margin: 0;
  min-width: 0;
  overflow-wrap: anywhere;
}

.attention-item--loading .attention-item__entries {
  padding-top: 2px;
}

@container (max-width: 400px) {
  .attention-item__grid {
    grid-template-areas:
      'tile title'
      'entries entries'
      'note note'
      'action action';
    grid-template-columns: 40px minmax(0, 1fr);
  }

  .attention-item__action {
    justify-self: start;
    margin-top: 4px;
  }

  .attention-item__entry {
    flex-wrap: wrap;
    row-gap: 0;
  }

  .attention-item__detail {
    flex: 0 1 auto;
    white-space: normal;
  }
}

.attention__clear {
  align-items: baseline;
  background: var(--success-soft);
  border-radius: 12px;
  color: var(--success-strong);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 4px 10px;
  margin-top: 14px;
  padding: 12px 14px;
}

.attention__clear strong {
  font-size: 14px;
}

.attention__clear span {
  color: var(--lm-muted);
}
</style>
