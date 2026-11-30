<template>
  <div class="log" data-inspect="crm.log">
    <div class="log__head">
      <p class="log__hint">
        What was sent to this CRM and what it answered. A failed push is tried once more after a minute.
        <template v-if="canPull">Deposits are checked every 10 minutes.</template>
      </p>
      <UiButton v-if="canPull" variant="outline" icon="mdi-cash-check" :loading="pulling" @click="emit('pull')">Check status now</UiButton>
    </div>

    <p v-if="outcome" class="log__outcome" :class="{ 'log__outcome--bad': outcomeBad }" role="status">{{ outcome }}</p>

    <p v-if="!entries.length" class="log__empty">Nothing yet. Leads you buy will show up here as they are sent.</p>

    <ul v-else class="log__list">
      <li v-for="entry in entries" :key="entry.id + entry.attempt" class="entry">
        <button type="button" class="entry__row" :aria-expanded="open === entry.id" @click="open = open === entry.id ? '' : entry.id">
          <span class="dot" :class="`dot--${entry.status}`" :title="entry.status" />
          <span class="entry__what">
            <b>{{ title(entry) }}</b>
            <small>{{ subtitle(entry) }}</small>
          </span>
          <span class="entry__code" :class="{ 'entry__code--bad': entry.status === 'failed' }">{{ short(entry) }}</span>
          <span class="entry__time">{{ ago(entry.createdAt) }}</span>
          <v-icon :icon="open === entry.id ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="18" />
        </button>
        <div v-if="open === entry.id" class="entry__details">
          <p v-if="entry.error" class="entry__error">{{ entry.error }}</p>
          <dl v-if="entry.leadUuid || entry.externalId" class="entry__ids">
            <div v-if="entry.leadUuid"><dt>Lead</dt><dd>{{ entry.leadUuid }}</dd></div>
            <div v-if="entry.externalId"><dt>CRM lead id</dt><dd>{{ entry.externalId }}</dd></div>
          </dl>
          <template v-if="entry.url">
            <div class="code">
              <span class="code__title">Request</span>
              <pre><b>{{ entry.method }}</b> {{ entry.url }}<template v-for="(value, name) in entry.headers" :key="name">
{{ name }}: {{ value }}</template><template v-if="entry.body">

{{ entry.body }}</template></pre>
            </div>
            <div class="code">
              <span class="code__title">Response <em v-if="entry.responseCode !== null">{{ entry.responseCode }}</em><em v-if="entry.durationMs">{{ entry.durationMs }} ms</em></span>
              <pre v-if="entry.responseBody">{{ entry.responseBody }}</pre>
              <pre v-else class="code__muted">Empty body</pre>
            </div>
          </template>
          <p v-else-if="entry.responseBody" class="entry__note">{{ entry.responseBody }}</p>
          <p v-if="entry.status === 'retry' && entry.nextAttemptAt" class="entry__note">Next try {{ new Date(entry.nextAttemptAt).toLocaleTimeString() }}</p>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import type { CrmDelivery } from '@/crmConnections'

defineProps<{
  entries: CrmDelivery[]
  canPull: boolean
  pulling: boolean
  outcome: string
  outcomeBad: boolean
}>()

const emit = defineEmits<{ pull: [] }>()

const open = ref('')

function title(entry: CrmDelivery): string {
  if (entry.kind === 'deposit') return 'Deposit'
  if (entry.kind === 'pull') return 'Deposit check'
  return entry.isTest ? 'Test lead' : 'Lead pushed'
}

function subtitle(entry: CrmDelivery): string {
  if (entry.kind === 'deposit') return `Lead ${entry.leadUuid?.slice(0, 8) ?? ''} approved`
  if (entry.kind === 'pull') return entry.error || entry.responseBody
  if (entry.isTest) return 'Sample lead'
  return entry.leadUuid ? `Lead ${entry.leadUuid.slice(0, 8)}` : ''
}

function short(entry: CrmDelivery): string {
  if (entry.kind === 'deposit') return 'approved'
  if (entry.status === 'retry') return 'retry'
  if (entry.status === 'failed') return entry.responseCode === null ? 'error' : String(entry.responseCode)
  return entry.responseCode === null ? 'ok' : String(entry.responseCode)
}

function ago(at: string): string {
  const seconds = Math.max(0, Math.round((Date.now() - new Date(at).getTime()) / 1000))
  if (seconds < 60) return 'just now'
  if (seconds < 3600) return `${Math.round(seconds / 60)}m ago`
  if (seconds < 86400) return `${Math.round(seconds / 3600)}h ago`
  return `${Math.round(seconds / 86400)}d ago`
}
</script>

<style scoped>
.log {
  display: grid;
  gap: 14px;
}

.log__head {
  align-items: flex-start;
  display: flex;
  gap: 14px;
  justify-content: space-between;
}

.log__hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.log__outcome {
  background: #d9f7e5;
  border-radius: 10px;
  color: #0b6b34;
  font-size: 13px;
  margin: 0;
  padding: 9px 12px;
}

.log__outcome--bad {
  background: #fde0e0;
  color: #a1181d;
}

.log__empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
  padding: 20px 0;
  text-align: center;
}

.log__list {
  display: grid;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.entry {
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  overflow: hidden;
}

.entry__row {
  align-items: center;
  background: transparent;
  border: 0;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 10px;
  padding: 9px 12px;
  text-align: left;
  width: 100%;
}

.entry__row:hover {
  background: var(--lm-lavender);
}

.dot {
  background: #c9ccdf;
  border-radius: 50%;
  flex-shrink: 0;
  height: 9px;
  width: 9px;
}

.dot--sent { background: #1fb86a; }
.dot--retry { background: #f2a516; }
.dot--failed { background: #d6393f; }

.entry__what {
  display: grid;
  flex: 1;
  min-width: 0;
}

.entry__what small {
  color: var(--lm-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.entry__code {
  font-size: 12px;
  font-weight: 700;
}

.entry__code--bad {
  color: #b42318;
}

.entry__time {
  color: var(--lm-muted);
  font-size: 12px;
  min-width: 62px;
  text-align: right;
}

.entry__details {
  border-top: 1px solid var(--lm-border);
  display: grid;
  gap: 10px;
  padding: 12px;
}

.entry__error {
  color: #b42318;
  font-size: 13px;
  margin: 0;
  overflow-wrap: anywhere;
}

.entry__note {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.entry__ids {
  display: grid;
  gap: 4px;
  margin: 0;
}

.entry__ids div {
  display: flex;
  font-size: 13px;
  gap: 10px;
}

.entry__ids dt {
  color: var(--lm-muted);
  min-width: 90px;
}

.entry__ids dd {
  margin: 0;
  overflow-wrap: anywhere;
}

.code {
  display: grid;
  gap: 6px;
}

.code__title {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.code__title em {
  background: var(--lm-lavender);
  border-radius: 999px;
  font-style: normal;
  margin-left: 6px;
  padding: 1px 8px;
  text-transform: none;
}

.code pre {
  background: #10132d;
  border-radius: 10px;
  color: #d9dcff;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  margin: 0;
  max-height: 220px;
  overflow: auto;
  padding: 10px 12px;
  white-space: pre-wrap;
  word-break: break-all;
}

.code pre b {
  color: #8ff0b6;
}

.code__muted {
  color: #6f759c !important;
}
</style>
